<?php

use App\Models\Payment;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a payment can be initiated for an accepted transaction', function (): void {
    $seller = User::factory()->create();
    $token = $seller->createToken('api')->plainTextToken;

    $createResponse = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/transactions', [
            'item_name' => 'MacBook Air',
            'description' => 'M2 model',
            'currency' => 'GHS',
            'delivery_duration_days' => 2,
            'items' => [
                [
                    'name' => 'MacBook Air',
                    'description' => 'M2 model',
                    'quantity' => 1,
                    'unit_price' => 12000,
                ],
            ],
        ]);

    $reference = $createResponse->json('data.reference');

    $this->postJson("/api/v1/transactions/{$reference}/accept", [
        'buyer_name' => 'Ama Boateng',
        'buyer_phone' => '0241234567',
        'buyer_email' => 'ama@example.com',
    ])->assertSuccessful();

    $response = $this->postJson("/api/v1/transactions/{$reference}/payments", [
        'channel' => 'mtn_momo',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.transaction.reference', $reference);

    $payment = Payment::query()->where('transaction_id', Transaction::query()->where('reference', $reference)->firstOrFail()->id)->firstOrFail();

    expect($payment->provider_reference)->toStartWith('PAY-');
    expect($payment->status)->toBe('pending');
});

test('a payment webhook can mark a payment as succeeded and fund the transaction', function (): void {
    $seller = User::factory()->create();
    $token = $seller->createToken('api')->plainTextToken;

    $createResponse = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/transactions', [
            'item_name' => 'Samsung A54',
            'description' => 'Sealed box',
            'currency' => 'GHS',
            'delivery_duration_days' => 3,
            'items' => [
                [
                    'name' => 'Samsung A54',
                    'description' => 'Sealed box',
                    'quantity' => 1,
                    'unit_price' => 2200,
                ],
            ],
        ]);

    $reference = $createResponse->json('data.reference');

    $this->postJson("/api/v1/transactions/{$reference}/accept", [
        'buyer_name' => 'Ama Boateng',
        'buyer_phone' => '0241234567',
        'buyer_email' => 'ama@example.com',
    ])->assertSuccessful();

    $paymentResponse = $this->postJson("/api/v1/transactions/{$reference}/payments", [
        'channel' => 'mtn_momo',
    ]);

    $providerReference = $paymentResponse->json('data.provider_reference');

    $this->postJson('/api/v1/payments/webhook', [
        'provider_reference' => $providerReference,
        'status' => 'succeeded',
        'raw_payload' => [
            'provider_reference' => $providerReference,
            'amount' => 2200,
        ],
    ])
        ->assertSuccessful()
        ->assertJsonPath('message', 'Payment webhook processed successfully.')
        ->assertJsonPath('data.status', 'succeeded')
        ->assertJsonPath('data.transaction.reference', $reference);

    $this->assertDatabaseHas('transactions', [
        'reference' => $reference,
        'status' => 'funded',
    ]);

    $this->assertDatabaseHas('payments', [
        'provider_reference' => $providerReference,
        'status' => 'succeeded',
    ]);
});

test('a payment webhook can mark a payment as failed', function (): void {
    $seller = User::factory()->create();
    $token = $seller->createToken('api')->plainTextToken;

    $createResponse = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/transactions', [
            'item_name' => 'iPhone 15',
            'description' => 'Pink',
            'currency' => 'GHS',
            'delivery_duration_days' => 2,
            'items' => [
                [
                    'name' => 'iPhone 15',
                    'description' => 'Pink',
                    'quantity' => 1,
                    'unit_price' => 8500,
                ],
            ],
        ]);

    $reference = $createResponse->json('data.reference');

    $this->postJson("/api/v1/transactions/{$reference}/accept", [
        'buyer_name' => 'Ama Boateng',
        'buyer_phone' => '0241234567',
        'buyer_email' => 'ama@example.com',
    ])->assertSuccessful();

    $paymentResponse = $this->postJson("/api/v1/transactions/{$reference}/payments", [
        'channel' => 'mtn_momo',
    ]);

    $providerReference = $paymentResponse->json('data.provider_reference');

    $this->postJson('/api/v1/payments/webhook', [
        'provider_reference' => $providerReference,
        'status' => 'failed',
        'failed_reason' => 'Insufficient funds.',
        'raw_payload' => [
            'provider_reference' => $providerReference,
        ],
    ])
        ->assertSuccessful()
        ->assertJsonPath('data.status', 'failed')
        ->assertJsonPath('data.failed_reason', 'Insufficient funds.');

    $this->assertDatabaseHas('transactions', [
        'reference' => $reference,
        'status' => 'awaiting_payment',
    ]);
});
