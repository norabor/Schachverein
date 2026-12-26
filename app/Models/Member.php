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

    public function retiredNumbers(): HasMany
    {
        return $this->hasMany(RetiredMemberNumber::class);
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

    /**
     * Search by part of the first, last or birth name, or by member number
     * (REQ-003). Every word must match, so "anna schmi" finds Anna Schmidt.
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        foreach (preg_split('/\s+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $like = '%'.$word.'%';
            $query->where(function (Builder $q) use ($like) {
                $q->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('birth_name', 'like', $like)
                    ->orWhere('member_number', 'like', $like);
            });
        }
    }

    /**
     * Suggest the next free member number: one more than the highest
     * numeric number ever given out, keeping leading zeros (REQ-016).
     */
    public static function suggestNextNumber(): string
    {
        $numbers = self::pluck('member_number')
            ->merge(RetiredMemberNumber::pluck('member_number'))
            ->filter(fn (string $number) => ctype_digit($number));

        if ($numbers->isEmpty()) {
            return '1';
        }

        $highest = $numbers->sortBy(fn (string $n) => (int) $n)->last();
        $next = (string) ((int) $highest + 1);

        return str_pad($next, strlen($highest), '0', STR_PAD_LEFT);
    }

    /** @return list<string> */
    public function nationalityCodes(): array
    {
        return $this->nationalities->pluck('country_code')->all();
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
