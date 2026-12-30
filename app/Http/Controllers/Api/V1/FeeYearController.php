<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeeResource;
use App\Http\Resources\FeeYearResource;
use App\Models\FeeYear;
use App\Services\Exchange\TabularFile;
use App\Services\FeeService;
use App\Support\Audit;
use App\Support\Iban;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/** Fee years with their rules (REQ-008), calculation (REQ-009), billing (REQ-011) and fee list (REQ-012). */
class FeeYearController extends Controller
{
    public function __construct(private FeeService $fees) {}

    public function index(): JsonResponse
    {
        $this->authorize('fees.view');

        return response()->json(['data' => FeeYearResource::collection(FeeYear::with('categories')->orderByDesc('year')->get())->resolve()]);
    }

    public function show(FeeYear $feeYear): JsonResponse
    {
        $this->authorize('fees.view');

        return response()->json(['data' => (new FeeYearResource($feeYear->load('categories')))->resolve()]);
    }

    /** Creates a year: a copy of the latest earlier year's rules, or the club's starting rules (REQ-008, REQ-020). */
    public function store(Request $request): JsonResponse
    {
        $this->authorize('fee-rules.write');
        $data = $request->validate([
            'year' => ['required', 'integer', 'min:1990', 'max:2200', 'unique:fee_years,year'],
            'copy_from' => ['nullable', 'integer', 'exists:fee_years,year'],
        ], ['year.unique' => 'Dieses Beitragsjahr gibt es schon.'], ['year' => 'Jahr']);

        $source = isset($data['copy_from'])
            ? FeeYear::with('categories')->where('year', $data['copy_from'])->first()
            : FeeYear::with('categories')->where('year', '<', $data['year'])->orderByDesc('year')->first();
        $year = $source ? $source->copyTo($data['year']) : FeeYear::createWithDefaults($data['year']);
        Audit::log('fee_year.created', $year, ['year' => $year->year, 'copied_from' => $source?->year]);

        return response()->json(['data' => (new FeeYearResource($year))->resolve()], 201);
    }

    public function update(Request $request, FeeYear $feeYear): JsonResponse
    {
        $this->authorize('fee-rules.write');

        return response()->json(['data' => (new FeeYearResource($this->fees->updateRules($feeYear, $request->all())))->resolve()]);
    }

    public function destroy(FeeYear $feeYear): JsonResponse
    {
        $this->authorize('fee-rules.write');
        if ($feeYear->status->isFrozen() || $feeYear->fees()->exists()) {
            throw ValidationException::withMessages(['year' => 'Nur ein Jahr in Vorbereitung ohne Beiträge kann gelöscht werden.']);
        }
        Audit::log('fee_year.deleted', $feeYear, ['year' => $feeYear->year]);
        $feeYear->delete();

        return response()->json(null, 204);
    }

    public function calculate(FeeYear $feeYear): JsonResponse
    {
        $this->authorize('fees.write');
        $stats = $this->fees->calculateYear($feeYear);

        return response()->json(['data' => (new FeeYearResource($feeYear->fresh('categories')))->resolve(), 'meta' => $stats]);
    }

    public function bill(FeeYear $feeYear): JsonResponse
    {
        $this->authorize('fees.write');

        return response()->json(['data' => (new FeeYearResource($this->fees->bill($feeYear)->load('categories')))->resolve()]);
    }

    public function close(FeeYear $feeYear): JsonResponse
    {
        $this->authorize('fees.write');

        return response()->json(['data' => (new FeeYearResource($this->fees->close($feeYear)->load('categories')))->resolve()]);
    }

    public function fees(Request $request, FeeYear $feeYear): JsonResponse
    {
        $this->authorize('fees.view');
        $query = $feeYear->fees()->with(['member', 'feeYear', 'payments'])
            ->join('members', 'members.id', '=', 'member_fees.member_id')
            ->select('member_fees.*')->orderBy('members.last_name')->orderBy('members.first_name');
        if ($status = $request->query('status')) {
            $status === 'unpaid' ? $query->whereColumn('paid_cents', '<', 'amount_cents') : $query->where('member_fees.status', $status);
        }
        if ($request->boolean('manual')) {
            $query->where('is_manual', true);
        }
        if (($q = trim((string) $request->query('q'))) !== '') {
            $query->where(fn ($w) => $w->where('members.last_name', 'like', "%$q%")->orWhere('members.first_name', 'like', "%$q%")
                ->orWhere('members.member_number', 'like', "%$q%"));
        }

        return response()->json(['data' => FeeResource::collection($query->get())->resolve()]);
    }

    /** CSV for the bank or accounting software (REQ-012). */
    public function exportFeeList(FeeYear $feeYear): Response
    {
        $this->authorize('exports.run');
        if (! $feeYear->status->isFrozen()) {
            throw ValidationException::withMessages(['year' => 'Die Beitragsliste kann erst nach der Abrechnung des Jahres heruntergeladen werden.']);
        }
        $fees = $feeYear->fees()->with(['member.activeMandate'])->get()
            ->sortBy(fn ($f) => [$f->member->last_name, $f->member->first_name]);
        Audit::log('export.fee_list', $feeYear, ['year' => $feeYear->year, 'rows' => $fees->count()]);
        Audit::log('bank.viewed', null, ['view' => 'fee_list', 'year' => $feeYear->year, 'members' => $fees->count()]);

        $headers = ['Mitgliedsnummer', 'Nachname', 'Vorname', 'Kontoinhaber', 'IBAN', 'BIC', 'Mandatsreferenz',
            'Mandatsdatum', 'Zahlungsweise', 'Betrag', 'Bezahlt', 'Offen', 'Manuell', 'Begründung'];
        $rows = $fees->map(function ($f) {
            $m = $f->member;
            $mandate = $m->activeMandate;

            return [
                $m->member_number, $m->last_name, $m->first_name, $m->account_holder ?? $m->fullName(),
                Iban::normalize($m->iban), $m->bic, $mandate?->reference, $mandate?->signed_on?->toDateString(),
                $mandate ? 'SEPA-Lastschrift' : 'Überweisung',
                Money::decimal($f->amount_cents), Money::decimal($f->paid_cents), Money::decimal($f->openCents()),
                $f->is_manual ? 'manuell' : '', $f->manual_reason,
            ];
        });

        return TabularFile::csv('beitragsliste-'.$feeYear->year.'.csv', $headers, $rows);
    }
}
