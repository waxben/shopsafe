<?php

namespace Database\Factories;

use App\Models\KycVerification;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KycVerification>
 */
class KycVerificationFactory extends Factory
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
            'full_name' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'ghana_card_number' => strtoupper(fake()->bothify('GHA########')),
            'address_line_one' => fake()->streetAddress(),
            'address_line_two' => fake()->optional()->secondaryAddress(),
            'city' => fake()->city(),
            'region' => fake()->state(),
            'country' => 'Ghana',
            'selfie_path' => 'kyc/selfie.jpg',
            'id_front_path' => 'kyc/id-front.jpg',
            'id_back_path' => 'kyc/id-back.jpg',
            'status' => 'pending',
            'rejection_reason' => null,
            'submitted_at' => now(),
            'reviewed_at' => null,
        ];
    }
}
