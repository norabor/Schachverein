<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Member> */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        $first = fake('de_DE')->firstName();
        $last = fake('de_DE')->lastName();

        return [
            'member_number' => (string) fake()->unique()->numberBetween(1000, 999999),
            'first_name' => $first,
            'last_name' => $last,
            'street' => fake('de_DE')->streetAddress(),
            'zip' => (string) fake()->numberBetween(53111, 53229),
            'city' => 'Bonn',
            'country' => 'DE',
            'birth_date' => fake()->dateTimeBetween('-70 years', '-20 years')->format('Y-m-d'),
            'email' => strtolower($first.'.'.$last.fake()->numberBetween(1, 99).'@example.org'),
            'entry_date' => fake()->dateTimeBetween('-15 years', '-1 year')->format('Y-m-d'),
            'membership_type' => 'active',
        ];
    }
}
