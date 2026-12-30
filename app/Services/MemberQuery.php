<?php

namespace App\Services;

use App\Models\Member;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Search, filters and sorting of the member table (REQ-003, REQ-019).
 * The same query serves the table and every download.
 *
 * Parameters: q, status (active|archived|all), under18, joined_in, left_in,
 * without_email, without_mandate, open_fees (all|year),
 * f[column][contains|empty|from|to|in], sort (column, -column for descending).
 */
final class MemberQuery
{
    private const SEARCH_FIELDS = ['first_name', 'last_name', 'birth_name', 'member_number', 'email', 'email_mother', 'email_father', 'phone', 'mobile', 'city', 'fide_id', 'comments'];

    public static function build(array $params): Builder
    {
        $query = Member::query()->with(['nationalities', 'activeMandate', 'familyGroup']);
        $query->select('members.*')->selectSub(self::openCentsSql(null), 'open_cents');

        match ($params['status'] ?? 'active') {
            'archived' => $query->archived(),
            'all' => null,
            default => $query->active(),
        };

        if (($q = trim((string) ($params['q'] ?? ''))) !== '') {
            $like = '%'.self::escapeLike(mb_strtolower($q)).'%';
            $query->where(function (Builder $w) use ($like) {
                foreach (self::SEARCH_FIELDS as $field) {
                    $w->orWhereRaw("LOWER(COALESCE($field, '')) LIKE ?", [$like]);
                }
            });
        }

        $today = Carbon::today();
        if (self::flag($params, 'under18')) {
            $query->where('birth_date', '>', $today->copy()->subYears(18)->toDateString());
        }
        if (! empty($params['joined_in'])) {
            $query->whereYear('entry_date', (int) $params['joined_in']);
        }
        if (! empty($params['left_in'])) {
            $query->whereYear('leave_date', (int) $params['left_in']);
        }
        if (self::flag($params, 'without_email')) {
            $query->whereNull('email');
        }
        if (self::flag($params, 'without_mandate')) {
            $query->whereDoesntHave('mandates', fn ($m) => $m->whereNull('revoked_on'));
        }
        if (! empty($params['open_fees'])) {
            $year = $params['open_fees'] === 'all' ? null : (int) $params['open_fees'];
            $query->whereHas('fees', function ($f) use ($year) {
                $f->whereColumn('paid_cents', '<', 'amount_cents');
                if ($year) {
                    $f->whereHas('feeYear', fn ($y) => $y->where('year', $year));
                }
            });
        }

        foreach ((array) ($params['f'] ?? []) as $column => $filter) {
            if (is_array($filter) && array_key_exists($column, MemberColumns::all())) {
                self::applyFilter($query, $column, $filter);
            }
        }

        self::applySort($query, (string) ($params['sort'] ?? 'last_name'));

        return $query;
    }

    private static function applyFilter(Builder $query, string $column, array $filter): void
    {
        $type = MemberColumns::all()[$column]['type'];
        $empty = self::flag($filter, 'empty');

        switch ($column) {
            case 'nationalities':
                $values = self::listValues($filter['in'] ?? null);
                if ($empty) {
                    $query->whereDoesntHave('nationalities');
                } elseif ($values) {
                    $query->whereHas('nationalities', fn ($n) => $n->whereIn('country', $values));
                }

                return;
            case 'status':
                $values = self::listValues($filter['in'] ?? null);
                if (count($values) === 1) {
                    $values[0] === 'archived' ? $query->archived() : $query->active();
                }

                return;
            case 'payment_method':
                $values = self::listValues($filter['in'] ?? null);
                if (count($values) === 1) {
                    $values[0] === 'sepa'
                        ? $query->whereHas('mandates', fn ($m) => $m->whereNull('revoked_on'))
                        : $query->whereDoesntHave('mandates', fn ($m) => $m->whereNull('revoked_on'));
                }

                return;
            case 'mandate_reference':
                if ($empty) {
                    $query->whereDoesntHave('mandates', fn ($m) => $m->whereNull('revoked_on'));
                } elseif (($text = trim((string) ($filter['contains'] ?? ''))) !== '') {
                    $query->whereHas('mandates', fn ($m) => $m->whereNull('revoked_on')
                        ->whereRaw('LOWER(reference) LIKE ?', ['%'.self::escapeLike(mb_strtolower($text)).'%']));
                }

                return;
            case 'family_group':
                if ($empty) {
                    $query->whereNull('family_group_id');
                } elseif (($text = trim((string) ($filter['contains'] ?? ''))) !== '') {
                    $query->whereHas('familyGroup', fn ($g) => $g->whereRaw('LOWER(name) LIKE ?', ['%'.self::escapeLike(mb_strtolower($text)).'%']));
                }

                return;
            case 'iban':
                // IBANs are encrypted, so they are compared after decryption.
                if ($empty) {
                    $query->whereNull('iban');
                } elseif (($text = strtoupper(preg_replace('/\s+/', '', (string) ($filter['contains'] ?? '')))) !== '') {
                    $ids = Member::whereNotNull('iban')->get(['id', 'iban'])
                        ->filter(fn ($m) => str_contains((string) $m->iban, $text))->pluck('id');
                    $query->whereIn('members.id', $ids);
                }

                return;
            case 'age':
                $today = Carbon::today();
                if ($empty) {
                    $query->whereNull('birth_date');
                }
                if (isset($filter['from']) && $filter['from'] !== '') {
                    $query->where('birth_date', '<=', $today->copy()->subYears((int) $filter['from'])->toDateString());
                }
                if (isset($filter['to']) && $filter['to'] !== '') {
                    $query->where('birth_date', '>', $today->copy()->subYears((int) $filter['to'] + 1)->toDateString());
                }

                return;
            case 'open_cents':
                $sql = '('.self::openCentsSql(null)->toSql().')';
                $bindings = self::openCentsSql(null)->getBindings();
                if (isset($filter['from']) && $filter['from'] !== '') {
                    $query->whereRaw("$sql >= ?", [...$bindings, (int) round((float) $filter['from'] * 100)]);
                }
                if (isset($filter['to']) && $filter['to'] !== '') {
                    $query->whereRaw("$sql <= ?", [...$bindings, (int) round((float) $filter['to'] * 100)]);
                }

                return;
        }

        $col = 'members.'.$column;
        if ($empty) {
            $type === 'bool' ? $query->where($col, false) : $query->whereNull($col);

            return;
        }
        switch ($type) {
            case 'text':
                if (($text = trim((string) ($filter['contains'] ?? ''))) !== '') {
                    $query->whereRaw("LOWER(COALESCE($col, '')) LIKE ?", ['%'.self::escapeLike(mb_strtolower($text)).'%']);
                }
                break;
            case 'date':
                if (! empty($filter['from'])) {
                    $query->where($col, '>=', $filter['from']);
                }
                if (! empty($filter['to'])) {
                    $query->where($col, '<=', $filter['to']);
                }
                break;
            case 'number':
                if (isset($filter['from']) && $filter['from'] !== '') {
                    $query->whereRaw("CAST($col AS DECIMAL(20,0)) >= ?", [(int) $filter['from']]);
                }
                if (isset($filter['to']) && $filter['to'] !== '') {
                    $query->whereRaw("CAST($col AS DECIMAL(20,0)) <= ?", [(int) $filter['to']]);
                }
                break;
            case 'list':
                if ($values = self::listValues($filter['in'] ?? null)) {
                    $query->whereIn($col, $values);
                }
                break;
            case 'bool':
                if (isset($filter['in']) && $filter['in'] !== '') {
                    $query->where($col, filter_var($filter['in'], FILTER_VALIDATE_BOOL));
                }
                break;
        }
    }

    private static function applySort(Builder $query, string $sort): void
    {
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $key = ltrim($sort, '-');
        if (! array_key_exists($key, MemberColumns::all()) || $key === 'iban') {
            $key = 'last_name';
        }

        $flip = fn ($d) => $d === 'asc' ? 'desc' : 'asc';
        match ($key) {
            'age' => $query->orderBy('birth_date', $flip($direction)),
            'status' => $query->orderByRaw('CASE WHEN leave_date IS NOT NULL AND leave_date < ? THEN 1 ELSE 0 END '.$direction, [Carbon::today()->toDateString()]),
            'nationalities' => $query->orderBy(
                DB::table('member_nationalities')->selectRaw('MIN(country)')->whereColumn('member_id', 'members.id'), $direction),
            'payment_method', 'mandate_reference' => $query->orderBy(
                DB::table('sepa_mandates')->selectRaw('MAX(reference)')->whereColumn('member_id', 'members.id')->whereNull('revoked_on'), $direction),
            'family_group' => $query->orderBy(
                DB::table('family_groups')->select('name')->whereColumn('id', 'members.family_group_id'), $direction),
            'open_cents' => $query->orderBy('open_cents', $direction),
            'fide_id' => $query->orderByRaw('CAST(fide_id AS DECIMAL(20,0)) '.$direction),
            default => $query->orderBy('members.'.$key, $direction),
        };
        $query->orderBy('members.last_name')->orderBy('members.first_name')->orderBy('members.id');
    }

    public static function openCentsSql(?int $year): \Illuminate\Database\Query\Builder
    {
        $sub = DB::table('member_fees')
            ->selectRaw('COALESCE(SUM(amount_cents - paid_cents), 0)')
            ->whereColumn('member_fees.member_id', 'members.id');
        if ($year) {
            $sub->whereIn('fee_year_id', DB::table('fee_years')->select('id')->where('year', $year));
        }

        return $sub;
    }

    private static function flag(array $params, string $key): bool
    {
        return filter_var($params[$key] ?? false, FILTER_VALIDATE_BOOL);
    }

    private static function listValues(mixed $value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }

        return array_values(array_filter(array_map('strval', (array) $value), fn ($v) => $v !== ''));
    }

    private static function escapeLike(string $value): string
    {
        // A typed % or _ acts as a wildcard; that only widens the search.
        return $value;
    }
}
