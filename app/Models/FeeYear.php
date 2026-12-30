<?php

namespace App\Models;

use App\Enums\FeeCategoryKey;
use App\Enums\FeeYearStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class FeeYear extends Model
{
    protected $fillable = [
        'year', 'status', 'child_max_age', 'youth_max_age', 'bonn_pass_months',
        'family_two_months', 'family_three_months',
    ];

    protected $attributes = [
        'status' => 'draft',
        'child_max_age' => 12,
        'youth_max_age' => 17,
        'bonn_pass_months' => 3,
        'family_two_months' => 1,
        'family_three_months' => 2,
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'status' => FeeYearStatus::class,
            'child_max_age' => 'integer',
            'youth_max_age' => 'integer',
            'bonn_pass_months' => 'integer',
            'family_two_months' => 'integer',
            'family_three_months' => 'integer',
            'calculated_at' => 'datetime',
            'billed_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function categories(): HasMany
    {
        return $this->hasMany(FeeCategory::class)->orderBy('id');
    }

    public function fees(): HasMany
    {
        return $this->hasMany(MemberFee::class);
    }

    /** Age and category are decided on 1 January of the fee year (REQ-020). */
    public function referenceDate(): Carbon
    {
        return Carbon::create($this->year, 1, 1)->startOfDay();
    }

    public function category(FeeCategoryKey $key): ?FeeCategory
    {
        return $this->categories->firstWhere('key', $key->value);
    }

    /** Creates a year with the club's starting rules of REQ-020. */
    public static function createWithDefaults(int $year): self
    {
        $feeYear = self::create(['year' => $year]);
        foreach (FeeCategoryKey::cases() as $key) {
            $feeYear->categories()->create([
                'key' => $key->value,
                'name' => $key->label(),
                'yearly_cents' => $key->defaultYearlyCents(),
            ]);
        }

        return $feeYear->load('categories');
    }

    /** Copies this year's rules into a new draft year (REQ-008). */
    public function copyTo(int $year): self
    {
        $copy = self::create(['year' => $year] + $this->only([
            'child_max_age', 'youth_max_age', 'bonn_pass_months', 'family_two_months', 'family_three_months',
        ]));
        foreach ($this->categories as $category) {
            $copy->categories()->create($category->only(['key', 'name', 'yearly_cents']));
        }

        return $copy->load('categories');
    }
}
