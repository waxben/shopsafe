<?php

namespace Database\Factories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->numberBetween(1, 3);
        $unitPrice = fake()->randomFloat(2, 10, 1000);
        $amount = round($quantity * $unitPrice, 2);

        return [
            'reference' => 'TRX-'.strtoupper(Str::random(8)),
            'seller_id' => User::factory(),
            'buyer_id' => null,
            'item_name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'amount' => $amount,
            'currency' => 'GHS',
            'delivery_duration_days' => fake()->numberBetween(1, 7),
            'buyer_name' => null,
            'buyer_phone' => null,
            'buyer_email' => null,
            'status' => 'awaiting_buyer',
            'accepted_at' => null,
        ];
    }
}
