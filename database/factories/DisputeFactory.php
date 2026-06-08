<?php

namespace Database\Factories;

use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Dispute>
 */
class DisputeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $reference = 'DSP-'.strtoupper(Str::random(8));

        return [
            'reference' => $reference,
            'transaction_id' => Transaction::factory(),
            'opened_by_user_id' => User::factory(),
            'resolved_by_user_id' => null,
            'reason' => fake()->sentence(),
            'status' => 'open',
            'outcome' => null,
            'resolved_at' => null,
        ];
    }
}
