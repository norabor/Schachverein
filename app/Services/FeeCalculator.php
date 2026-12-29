<?php

namespace App\Services;

use App\Enums\FeeCategoryKey;
use App\Enums\MembershipType;
use App\Models\FeeYear;
use App\Models\Member;
use App\Support\Money;
use Illuminate\Support\Carbon;

/**
 * Calculates a member's yearly fee from the year's rules (REQ-009, REQ-020).
 *
 * Fee = yearly fee of the category × (charged months − discount months) / 12,
 * rounded to whole cents once at the end, so 12 months meet the yearly fee exactly.
 */
final class FeeCalculator
{
    private const MONTHS = [1 => 'Jan', 'Feb', 'Mär', 'Apr', 'Mai', 'Jun', 'Jul', 'Aug', 'Sep', 'Okt', 'Nov', 'Dez'];

    public function calculate(Member $member, FeeYear $year, int $familySize = 1): ?FeeResult
    {
        if (! $member->isMemberInYear($year->year)) {
            return null;
        }
        $year->loadMissing('categories');
        $ref = $year->referenceDate();
        $lines = [];
        $hints = [];

        [$key, $categoryText] = $this->category($member, $year, $ref, $hints);
        $category = $year->category($key);
        $yearly = $category?->yearly_cents ?? $key->defaultYearlyCents();
        $name = $category?->name ?? $key->label();
        $lines[] = ['text' => sprintf('Kategorie %s (%s): %s pro Jahr, %s pro Monat', $name, $categoryText,
            Money::format($yearly), $this->monthly($yearly)), 'amount_cents' => null];

        [$start, $end] = $this->monthRange($member, $year->year);
        $months = max(0, $end - $start + 1);
        if ($months === 0) {
            $lines[] = ['text' => 'Keine Beitragsmonate in diesem Jahr (Beitrag beginnt am Ersten des Folgemonats nach dem Eintritt).', 'amount_cents' => 0];

            return new FeeResult($key, 0, 0, 0, $lines, $hints);
        }
        $monthText = $months === 12 ? '12 Monate (Jan–Dez)' : sprintf('%d %s (%s–%s)', $months, $months === 1 ? 'Monat' : 'Monate', self::MONTHS[$start], self::MONTHS[$end]);
        $why = [];
        if ($member->entry_date && $member->entry_date->year === $year->year && $start > 1) {
            $why[] = 'Eintritt am '.$member->entry_date->format('d.m.Y');
        }
        if ($member->leave_date && $member->leave_date->year === $year->year && $end < 12) {
            $why[] = 'Austritt zum '.$member->leave_date->format('d.m.Y');
        }
        $lines[] = ['text' => 'Beitragsmonate: '.$monthText.($why ? ', '.implode(', ', $why) : ''),
            'amount_cents' => $this->share($yearly, $months)];

        $discount = 0;
        if ($member->bonn_pass) {
            if ($member->bonn_pass_valid_until === null || $member->bonn_pass_valid_until->gte($ref)) {
                $discount += $year->bonn_pass_months;
                $lines[] = ['text' => sprintf('Bonn-Ausweis: %d Monatsbeiträge weniger', $year->bonn_pass_months),
                    'amount_cents' => -$this->share($yearly, $year->bonn_pass_months)];
            } else {
                $hints[] = sprintf('Bonn-Ausweis war nur bis %s gültig und wird nicht berücksichtigt. Bitte einen neuen Nachweis anfordern.',
                    $member->bonn_pass_valid_until->format('d.m.Y'));
            }
        }

        $familyMonths = match (true) {
            $familySize >= 3 => $year->family_three_months,
            $familySize === 2 => $year->family_two_months,
            default => 0,
        };
        if ($familyMonths > 0) {
            $discount += $familyMonths;
            $lines[] = ['text' => sprintf('Familie (%d Mitglieder): %d %s weniger', $familySize, $familyMonths,
                $familyMonths === 1 ? 'Monatsbeitrag' : 'Monatsbeiträge'),
                'amount_cents' => -$this->share($yearly, $familyMonths)];
        }

        $charged = max(0, $months - $discount);
        if ($months - $discount < 0) {
            $hints[] = 'Die Ermäßigungen sind höher als der Beitrag; der Beitrag wird auf 0 € gesetzt.';
        }
        $amount = $this->share($yearly, $charged);
        $lines[] = ['text' => sprintf('Beitrag: %d %s × %s = %s', $charged, $charged === 1 ? 'Monat' : 'Monate',
            $this->monthly($yearly), Money::format($amount)), 'amount_cents' => $amount];

        return new FeeResult($key, $months, $discount, $amount, $lines, $hints);
    }

    /** @return array{0: FeeCategoryKey, 1: string} */
    private function category(Member $member, FeeYear $year, Carbon $ref, array &$hints): array
    {
        if ($member->membership_type === MembershipType::Passive) {
            return [FeeCategoryKey::Passive, 'passives Mitglied'];
        }
        if ($member->membership_type === MembershipType::Supporting) {
            return [FeeCategoryKey::Supporting, 'Fördermitglied'];
        }

        $age = $member->ageOn($ref);
        $ageText = $age === null ? 'Alter unbekannt' : sprintf('%d Jahre am %s', $age, $ref->format('d.m.Y'));
        if ($age === null) {
            $hints[] = 'Geburtsdatum fehlt: der Beitrag wird ohne Altersstufe berechnet.';
        } elseif ($age <= $year->child_max_age) {
            return [FeeCategoryKey::Child, $ageText];
        } elseif ($age <= $year->youth_max_age) {
            return [FeeCategoryKey::Youth, $ageText];
        }

        if ($member->reduced_reason !== null) {
            if ($member->reduced_valid_until === null || $member->reduced_valid_until->gte($ref)) {
                return [FeeCategoryKey::Reduced, $ageText.', '.$member->reduced_reason->label()];
            }
            $hints[] = sprintf('Ermäßigung (%s) war nur bis %s gültig und wird nicht berücksichtigt. Bitte einen neuen Nachweis anfordern.',
                $member->reduced_reason->label(), $member->reduced_valid_until->format('d.m.Y'));
        }

        return [FeeCategoryKey::Adult, $ageText];
    }

    /**
     * First and last charged month. The fee starts on the first of the month
     * after the date of entry (on the day itself when the member joins on the
     * first of a month) and runs up to and including the month of leave.
     *
     * @return array{0: int, 1: int}
     */
    public function monthRange(Member $member, int $year): array
    {
        $start = 1;
        if ($member->entry_date && $member->entry_date->year === $year) {
            $start = $member->entry_date->day === 1 ? $member->entry_date->month : $member->entry_date->month + 1;
        }
        $end = 12;
        if ($member->leave_date && $member->leave_date->year === $year) {
            $end = $member->leave_date->month;
        }

        return [$start, $end];
    }

    private function share(int $yearlyCents, int $months): int
    {
        return (int) round($yearlyCents * $months / 12);
    }

    private function monthly(int $yearlyCents): string
    {
        $exact = $yearlyCents % 12 === 0;

        return ($exact ? '' : 'rund ').Money::format((int) round($yearlyCents / 12));
    }
}
