<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\MembershipType;
use App\Enums\ReducedReason;
use Carbon\CarbonInterface;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    /** Attributes that hold bank details: every view or change is logged (REQ-006). */
    public const BANK_FIELDS = ['iban', 'bic', 'bank_name', 'account_holder'];

    /** Personal attributes cleared when a member is anonymised (REQ-014). */
    public const PERSONAL_FIELDS = [
        'first_name', 'last_name', 'birth_name', 'street', 'zip', 'city', 'country', 'birth_date',
        'place_of_birth', 'gender', 'mother_name', 'father_name', 'phone', 'mobile', 'email',
        'email_mother', 'email_father', 'iban', 'bic', 'bank_name', 'account_holder', 'fide_id',
        'fide_nation', 'comments', 'reduced_reason', 'reduced_valid_until', 'bonn_pass_valid_until',
    ];

    protected $fillable = [
        'member_number', 'first_name', 'last_name', 'birth_name', 'street', 'zip', 'city', 'country',
        'birth_date', 'place_of_birth', 'gender', 'mother_name', 'father_name', 'phone', 'mobile',
        'email', 'email_mother', 'email_father', 'iban', 'bic', 'bank_name', 'account_holder',
        'entry_date', 'leave_date', 'fide_id', 'fide_nation', 'comments', 'membership_type',
        'reduced_reason', 'reduced_valid_until', 'bonn_pass', 'bonn_pass_valid_until', 'family_group_id',
    ];

    protected $attributes = [
        'membership_type' => 'active',
        'bonn_pass' => false,
    ];

    protected function casts(): array
    {
        return [
            'iban' => 'encrypted',
            'birth_date' => 'date:Y-m-d',
            'entry_date' => 'date:Y-m-d',
            'leave_date' => 'date:Y-m-d',
            'reduced_valid_until' => 'date:Y-m-d',
            'bonn_pass_valid_until' => 'date:Y-m-d',
            'gender' => Gender::class,
            'membership_type' => MembershipType::class,
            'reduced_reason' => ReducedReason::class,
            'bonn_pass' => 'boolean',
            'anonymised_at' => 'datetime',
        ];
    }

    public function nationalities(): HasMany
    {
        return $this->hasMany(MemberNationality::class);
    }

    public function mandates(): HasMany
    {
        return $this->hasMany(SepaMandate::class)->orderByDesc('signed_on');
    }

    public function activeMandate(): HasOne
    {
        return $this->hasOne(SepaMandate::class)->whereNull('revoked_on')->latestOfMany('signed_on');
    }

    public function fees(): HasMany
    {
        return $this->hasMany(MemberFee::class);
    }

    public function familyGroup(): BelongsTo
    {
        return $this->belongsTo(FamilyGroup::class);
    }

    public function fullName(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
    }

    /** A member is archived once the date of leave has passed (REQ-002). */
    public function isArchived(?CarbonInterface $on = null): bool
    {
        $on ??= Carbon::today();

        return $this->leave_date !== null && $this->leave_date->lt($on->copy()->startOfDay());
    }

    public function ageOn(CarbonInterface $date): ?int
    {
        return $this->birth_date ? (int) floor($this->birth_date->diffInYears($date)) : null;
    }

    /** Whether the member belongs to the club at some time in the given year. */
    public function isMemberInYear(int $year): bool
    {
        if ($this->entry_date && $this->entry_date->year > $year) {
            return false;
        }

        return ! ($this->leave_date && $this->leave_date->year < $year);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('leave_date')->orWhere('leave_date', '>=', Carbon::today()->toDateString()));
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('leave_date')->where('leave_date', '<', Carbon::today()->toDateString());
    }

    public function scopeMemberInYear(Builder $query, int $year): Builder
    {
        return $query
            ->where(fn ($q) => $q->whereNull('entry_date')->orWhere('entry_date', '<=', "$year-12-31"))
            ->where(fn ($q) => $q->whereNull('leave_date')->orWhere('leave_date', '>=', "$year-01-01"));
    }
}
