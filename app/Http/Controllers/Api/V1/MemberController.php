<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeeResource;
use App\Http\Resources\MemberResource;
use App\Models\AuditLog;
use App\Models\Member;
use App\Services\Exchange\TabularFile;
use App\Services\MemberColumns;
use App\Services\MemberQuery;
use App\Services\MemberService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class MemberController extends Controller
{
    public function __construct(private MemberService $members) {}

    /** Member table with search, filters, sorting and pages (REQ-003, REQ-019). */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('members.view');
        $params = $request->query();
        $perPage = min(max((int) ($params['per_page'] ?? 25), 1), 500);
        $page = MemberQuery::build($params)->paginate($perPage)->withQueryString();
        $columns = $this->columns($request);
        $rows = $page->getCollection()->map(fn (Member $m) => MemberResource::values($m));

        if (array_filter($columns, fn ($c) => MemberColumns::isBank($c)) && $rows->isNotEmpty()) {
            Audit::log('bank.viewed', null, ['view' => 'member_table', 'members' => $rows->count(),
                'columns' => array_values(array_filter($columns, fn ($c) => MemberColumns::isBank($c)))]);
        }

        return response()->json([
            'data' => $rows->values(),
            'meta' => [
                'total' => $page->total(), 'per_page' => $page->perPage(), 'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(), 'columns' => $columns,
            ],
        ]);
    }

    /** The shown list as CSV, JSON or Excel: same search, filters, columns and order (REQ-019). */
    public function export(Request $request): Response
    {
        $this->authorize('exports.run');
        $format = $request->query('format', 'csv');
        abort_unless(in_array($format, ['csv', 'json', 'xlsx'], true), 422, 'Unbekanntes Format.');
        $columns = $this->columns($request);
        $members = MemberQuery::build($request->query())->get();
        $rows = $members->map(fn (Member $m) => MemberResource::values($m));
        $all = MemberColumns::all();

        Audit::log('export.members', null, ['format' => $format, 'members' => $rows->count(), 'columns' => $columns,
            'filters' => collect($request->query())->except(['format', 'columns', 'page', 'per_page'])->all()]);
        if (array_filter($columns, fn ($c) => MemberColumns::isBank($c))) {
            Audit::log('bank.viewed', null, ['view' => 'member_download', 'format' => $format, 'members' => $rows->count()]);
        }

        $name = 'mitglieder-'.Carbon::now()->format('Y-m-d');
        if ($format === 'json') {
            return TabularFile::json($name.'.json', [
                'format_version' => 1, 'table' => 'members', 'exported_at' => now()->toIso8601String(),
                'columns' => $columns,
                'rows' => $rows->map(fn ($r) => collect($columns)->mapWithKeys(fn ($c) => [$c => $r[$c] ?? null])->all())->values(),
            ]);
        }
        $headers = array_map(fn ($c) => $all[$c]['label'], $columns);
        $lines = $rows->map(fn ($r) => array_map(fn ($c) => MemberResource::display($c, $r[$c] ?? null, $r), $columns));

        return $format === 'xlsx'
            ? TabularFile::xlsx($name.'.xlsx', $headers, $lines)
            : TabularFile::csv($name.'.csv', $headers, $lines);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('members.write');
        $member = $this->members->create($request->all());

        return response()->json(['data' => MemberResource::values($member->fresh())], 201);
    }

    public function show(Member $member): JsonResponse
    {
        $this->authorize('members.view');
        if ($member->iban || $member->bic || $member->bank_name || $member->account_holder) {
            Audit::log('bank.viewed', $member, ['view' => 'member']);
        }

        return response()->json(['data' => MemberResource::values($member)]);
    }

    public function update(Request $request, Member $member): JsonResponse
    {
        $this->authorize('members.write');
        $this->members->update($member, $request->all());

        return response()->json(['data' => MemberResource::values($member->fresh())]);
    }

    /** Archives a member with a date of leave, by default 31 December (REQ-002). */
    public function archive(Request $request, Member $member): JsonResponse
    {
        $this->authorize('members.write');
        $this->members->archive($member, $request->input('leave_date'));

        return response()->json(['data' => MemberResource::values($member->fresh())]);
    }

    public function restore(Member $member): JsonResponse
    {
        $this->authorize('members.write');
        $this->members->update($member, ['leave_date' => null]);

        return response()->json(['data' => MemberResource::values($member->fresh())]);
    }

    public function nextNumber(): JsonResponse
    {
        $this->authorize('members.write');

        return response()->json(['data' => ['member_number' => $this->members->nextMemberNumber()]]);
    }

    public function fees(Member $member): JsonResponse
    {
        $this->authorize('fees.view');
        $fees = $member->fees()->with(['feeYear', 'payments'])->get()->sortByDesc(fn ($f) => $f->feeYear->year)->values();

        return response()->json([
            'data' => FeeResource::collection($fees)->resolve(),
            'meta' => ['open_cents' => $fees->sum(fn ($f) => $f->openCents())],
        ]);
    }

    public function history(Member $member): JsonResponse
    {
        $this->authorize('members.view');
        $logs = AuditLog::with('user')->where('subject_type', 'member')->where('subject_id', $member->id)
            ->latest('id')->limit(100)->get();

        return response()->json(['data' => $logs->map(fn ($l) => [
            'id' => $l->id, 'created_at' => $l->created_at->toIso8601String(), 'user' => $l->user?->name,
            'action' => $l->action, 'details' => $l->details,
        ])]);
    }

    public function anonymise(Member $member): JsonResponse
    {
        $this->authorize('members.delete');
        $this->members->anonymise($member);

        return response()->json(['data' => MemberResource::values($member->fresh())]);
    }

    public function destroy(Member $member): JsonResponse
    {
        $this->authorize('members.delete');
        $this->members->delete($member);

        return response()->json(null, 204);
    }

    /** All data stored about a member, for a GDPR request (REQ-014). */
    public function dataExport(Member $member): Response
    {
        $this->authorize('members.data-export');
        Audit::log('member.data_exported', $member);
        $member->load(['mandates', 'fees.feeYear', 'fees.payments']);

        return TabularFile::json('mitglied-'.$member->member_number.'-daten.json', [
            'format_version' => 1,
            'exported_at' => now()->toIso8601String(),
            'member' => MemberResource::values($member),
            'sepa_mandates' => $member->mandates->map(fn ($m) => $m->only(['reference', 'signed_on', 'revoked_on'])),
            'fees' => FeeResource::collection($member->fees)->resolve(),
            'audit_log' => AuditLog::with('user')->where('subject_type', 'member')->where('subject_id', $member->id)
                ->orderBy('id')->get()->map(fn ($l) => [
                    'created_at' => $l->created_at->toIso8601String(), 'user' => $l->user?->name, 'action' => $l->action,
                ]),
        ]);
    }

    /** @return list<string> */
    private function columns(Request $request): array
    {
        $requested = $request->query('columns');
        $requested = is_string($requested) ? explode(',', $requested) : (array) $requested;
        $valid = array_values(array_filter($requested, fn ($c) => array_key_exists($c, MemberColumns::all())));

        return $valid ?: MemberColumns::DEFAULT_VISIBLE;
    }
}
