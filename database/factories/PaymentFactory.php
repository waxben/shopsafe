<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amount = fake()->randomFloat(2, 100, 5000);

        return [
            'transaction_id' => Transaction::factory(),
            'provider' => 'hubtel-stub',
            'provider_reference' => 'PAY-'.strtoupper(Str::random(10)),
            'channel' => 'mtn_momo',
            'amount' => $amount,
            'currency' => 'GHS',
            'status' => 'pending',
            'payer_name' => fake()->name(),
            'payer_phone' => fake()->phoneNumber(),
            'payer_email' => fake()->safeEmail(),
            'raw_payload' => null,
            'initiated_at' => now(),
            'paid_at' => null,
            'processed_at' => null,
            'failed_reason' => null,
        ];
    }
}
