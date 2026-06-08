<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserProfile>
 */
class UserProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'phone' => fake()->optional()->phoneNumber(),
            'avatar_url' => fake()->optional()->url(),
            'address_line_one' => fake()->optional()->streetAddress(),
            'address_line_two' => fake()->optional()->secondaryAddress(),
            'city' => fake()->optional()->city(),
            'region' => fake()->optional()->state(),
            'country' => fake()->optional()->country(),
        ];
    }
}
