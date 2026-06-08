<?php

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a seller can create a transaction and list it', function (): void {
    $seller = User::factory()->create();
    $token = $seller->createToken('api')->plainTextToken;

    $response = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/transactions', [
            'item_name' => 'iPhone 15 Pro',
            'description' => 'Blue titanium',
            'currency' => 'GHS',
            'delivery_duration_days' => 2,
            'items' => [
                [
                    'name' => 'iPhone 15 Pro',
                    'description' => 'Blue titanium',
                    'quantity' => 1,
                    'unit_price' => 8000,
                ],
                [
                    'name' => 'Protective case',
                    'description' => 'Clear case',
                    'quantity' => 2,
                    'unit_price' => 50,
                ],
            ],
        ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.status', 'awaiting_buyer')
        ->assertJsonPath('data.item_name', 'iPhone 15 Pro')
        ->assertJsonPath('data.items.0.name', 'iPhone 15 Pro');

    $reference = $response->json('data.reference');

    expect($reference)->toStartWith('TRX-');

    $transaction = Transaction::query()->where('reference', $reference)->firstOrFail();

    expect($transaction->amount)->toBe('8100.00');
    expect($transaction->items)->toHaveCount(2);

    $this->withHeader('Authorization', "Bearer {$token}")
        ->getJson('/api/v1/transactions')
        ->assertSuccessful()
        ->assertJsonPath('data.0.reference', $reference);
});

test('a buyer can view and accept a transaction by reference', function (): void {
    $seller = User::factory()->create();
    $token = $seller->createToken('api')->plainTextToken;

    $createResponse = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/transactions', [
            'item_name' => 'Samsung A54',
            'description' => 'Used but clean',
            'currency' => 'GHS',
            'delivery_duration_days' => 3,
            'items' => [
                [
                    'name' => 'Samsung A54',
                    'description' => 'Used but clean',
                    'quantity' => 1,
                    'unit_price' => 2200,
                ],
            ],
        ]);

    $reference = $createResponse->json('data.reference');

    $this->getJson("/api/v1/transactions/{$reference}")
        ->assertSuccessful()
        ->assertJsonPath('data.reference', $reference)
        ->assertJsonPath('data.status', 'awaiting_buyer');

    $this->postJson("/api/v1/transactions/{$reference}/accept", [
        'buyer_name' => 'Ama Boateng',
        'buyer_phone' => '0241234567',
        'buyer_email' => 'ama@example.com',
    ])
        ->assertSuccessful()
        ->assertJsonPath('message', 'Transaction accepted successfully.')
        ->assertJsonPath('data.status', 'awaiting_payment')
        ->assertJsonPath('data.buyer.name', 'Ama Boateng');

    $this->assertDatabaseHas('transactions', [
        'reference' => $reference,
        'status' => 'awaiting_payment',
        'buyer_name' => 'Ama Boateng',
    ]);
});

test('the seller can update a transaction before it is accepted', function (): void {
    $seller = User::factory()->create();
    $token = $seller->createToken('api')->plainTextToken;

    $createResponse = $this->withHeader('Authorization', "Bearer {$token}")
        ->postJson('/api/v1/transactions', [
            'item_name' => 'iPhone 14',
            'description' => 'Original description',
            'currency' => 'GHS',
            'delivery_duration_days' => 5,
            'items' => [
                [
                    'name' => 'iPhone 14',
                    'description' => 'Original description',
                    'quantity' => 1,
                    'unit_price' => 5000,
                ],
            ],
        ]);

    $reference = $createResponse->json('data.reference');

    $this->withHeader('Authorization', "Bearer {$token}")
        ->patchJson("/api/v1/transactions/{$reference}", [
            'item_name' => 'iPhone 14 Pro',
            'description' => 'Updated description',
            'items' => [
                [
                    'name' => 'iPhone 14 Pro',
                    'description' => 'Updated description',
                    'quantity' => 1,
                    'unit_price' => 6200,
                ],
            ],
        ])
        ->assertSuccessful()
        ->assertJsonPath('message', 'Transaction updated successfully.')
        ->assertJsonPath('data.item_name', 'iPhone 14 Pro')
        ->assertJsonPath('data.amount', '6200.00');

    $this->assertDatabaseHas('transactions', [
        'reference' => $reference,
        'item_name' => 'iPhone 14 Pro',
        'status' => 'awaiting_buyer',
    ]);
});
