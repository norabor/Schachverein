<?php

namespace App\Models;

use App\Enums\Gender;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A club member (REQ-016). Bank details are in MemberBankAccount.
 */
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    protected $fillable = [
        'member_number',
        'first_name',
        'last_name',
        'birth_name',
        'street',
        'zip_code',
        'city',
        'country',
        'birth_date',
        'place_of_birth',
        'gender',
        'mother_name',
        'father_name',
        'phone',
        'mobile_phone',
        'email',
        'mother_email',
        'father_email',
        'fide_id',
        'fide_nation',
        'entry_date',
        'leave_date',
    ];

    protected $attributes = [
        'country' => 'DE',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'entry_date' => 'date',
            'leave_date' => 'date',
            'anonymised_at' => 'datetime',
            'gender' => Gender::class,
            'fide_id' => 'integer',
        ];
    }

    public function nationalities(): HasMany
    {
        return $this->hasMany(MemberNationality::class);
    }

    public function bankAccount(): HasOne
    {
        return $this->hasOne(MemberBankAccount::class);
    }

    public function sepaMandates(): HasMany
    {
        return $this->hasMany(SepaMandate::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(MemberFee::class);
    }

    /** Members without a date of leave (REQ-002). */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('leave_date');
    }

    /** Members with a date of leave (REQ-002). */
    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('leave_date');
    }

    public function isArchived(): bool
    {
        return $this->leave_date !== null;
    }

    public function isMinor(): bool
    {
        return $this->birth_date !== null && $this->birth_date->age < 18;
    }

    public function fullName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }
}
