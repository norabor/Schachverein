<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        $entry = fake()->dateTimeBetween('-30 years', 'now');

        return [
            'member_number' => (string) fake()->unique()->numberBetween(1000, 999999),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'street' => fake()->streetAddress(),
            'zip_code' => fake()->numerify('#####'),
            'city' => fake()->city(),
            'country' => 'DE',
            'birth_date' => fake()->dateTimeBetween('-80 years', '-6 years'),
            'place_of_birth' => fake()->city(),
            'gender' => fake()->randomElement(Gender::cases()),
            'email' => fake()->unique()->safeEmail(),
            'mobile_phone' => '+49 151 '.fake()->numerify('#######'),
            'entry_date' => $entry,
        ];
    }

    public function archived(): static
    {
        return $this->state(fn () => ['leave_date' => now()->subMonth()]);
    }

    public function minor(): static
    {
        return $this->state(fn () => [
            'birth_date' => fake()->dateTimeBetween('-17 years', '-6 years'),
            'mother_name' => fake()->name('female'),
            'mother_email' => fake()->safeEmail(),
        ]);
    }
}
