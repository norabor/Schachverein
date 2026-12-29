<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\FeeYearStatus;
use App\Enums\Gender;
use App\Enums\MembershipType;
use App\Enums\PaymentMethod;
use App\Enums\ReducedReason;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberFee;
use App\Services\MemberColumns;
use App\Support\Countries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Lists the interface needs: countries, FIDE federations, choice lists and table columns. */
class MetaController extends Controller
{
    public function options(): JsonResponse
    {
        $enum = fn (string $class) => collect($class::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])->values();

        return response()->json(['data' => [
            'club_name' => config('club.name'),
            'default_country' => config('club.default_country'),
            'countries' => collect(Countries::all())->map(fn ($name, $code) => ['value' => $code, 'label' => $name])->values(),
            'fide_federations' => collect(config('fide.federations'))->sort()->map(fn ($name, $code) => ['value' => $code, 'label' => "$code – $name"])->values(),
            'genders' => $enum(Gender::class),
            'membership_types' => $enum(MembershipType::class),
            'reduced_reasons' => $enum(ReducedReason::class),
            'payment_methods' => $enum(PaymentMethod::class),
            'roles' => $enum(Role::class),
            'fee_year_statuses' => $enum(FeeYearStatus::class),
            'member_columns' => collect(MemberColumns::all())->map(fn ($c, $key) => [
                'key' => $key, 'label' => $c['label'], 'type' => $c['type'],
                'options' => isset($c['options']) ? collect($c['options'])->map(fn ($l, $v) => ['value' => (string) $v, 'label' => $l])->values() : null,
            ])->values(),
            'default_columns' => MemberColumns::DEFAULT_VISIBLE,
        ]]);
    }

    /** Former members past the retention period: the administrator decides to delete or anonymise (REQ-014). */
    public function retentionDue(Request $request): JsonResponse
    {
        $this->authorize('members.delete');
        $limit = Carbon::today()->subYears(config('club.retention_years'));
        $members = Member::whereNotNull('leave_date')->where('leave_date', '<', $limit->toDateString())
            ->whereNull('anonymised_at')->orderBy('leave_date')->get();

        return response()->json([
            'data' => $members->map(fn ($m) => [
                'id' => $m->id, 'member_number' => $m->member_number, 'name' => $m->fullName(),
                'leave_date' => $m->leave_date->toDateString(),
            ]),
            'meta' => ['retention_years' => config('club.retention_years'), 'left_before' => $limit->toDateString()],
        ]);
    }

    public function dashboard(): JsonResponse
    {
        $this->authorize('members.view');
        $year = (int) date('Y');

        return response()->json(['data' => [
            'active_members' => Member::active()->count(),
            'archived_members' => Member::archived()->count(),
            'joined_this_year' => Member::whereYear('entry_date', $year)->count(),
            'leaving_this_year' => Member::whereYear('leave_date', $year)->count(),
            'under_18' => Member::active()->where('birth_date', '>', Carbon::today()->subYears(18)->toDateString())->count(),
            'without_mandate' => Member::active()->whereDoesntHave('mandates', fn ($q) => $q->whereNull('revoked_on'))->count(),
            'open_cents' => (int) MemberFee::sum('amount_cents') - (int) MemberFee::sum('paid_cents'),
        ]]);
    }
}
