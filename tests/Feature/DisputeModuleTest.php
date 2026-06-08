<?php

use App\Models\Dispute;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('a buyer can open a dispute on a funded transaction', function (): void {
    $seller = User::factory()->create();
    $buyer = User::factory()->create([
        'email' => 'ama@example.com',
    ]);

    $sellerToken = $seller->createToken('api')->plainTextToken;
    $buyerToken = $buyer->createToken('api')->plainTextToken;

    $createResponse = $this->withHeader('Authorization', "Bearer {$sellerToken}")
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
        ],
    ])->assertSuccessful();

    $this->withHeader('Authorization', "Bearer {$buyerToken}")
        ->postJson("/api/v1/transactions/{$reference}/disputes", [
            'reason' => 'Wrong item delivered.',
        ])
        ->assertCreated()
        ->assertJsonPath('message', 'Dispute opened successfully.')
        ->assertJsonPath('data.status', 'open')
        ->assertJsonPath('data.transaction.reference', $reference);

    $this->assertDatabaseHas('disputes', [
        'transaction_id' => Transaction::query()->where('reference', $reference)->firstOrFail()->id,
        'status' => 'open',
    ]);
});

test('participants can add messages and evidence to a dispute', function (): void {
    Storage::fake('public');

    $seller = User::factory()->create();
    $buyer = User::factory()->create([
        'email' => 'ama@example.com',
    ]);

    $sellerToken = $seller->createToken('api')->plainTextToken;
    $buyerToken = $buyer->createToken('api')->plainTextToken;

    $createResponse = $this->withHeader('Authorization', "Bearer {$sellerToken}")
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
        ],
    ])->assertSuccessful();

    $this->withHeader('Authorization', "Bearer {$buyerToken}")
        ->postJson("/api/v1/transactions/{$reference}/disputes", [
            'reason' => 'The package was empty.',
        ])
        ->assertCreated();

    $dispute = Dispute::query()->whereHas('transaction', function ($query) use ($reference): void {
        $query->where('reference', $reference);
    })->firstOrFail();

    $this->withHeader('Authorization', "Bearer {$buyerToken}")
        ->postJson("/api/v1/disputes/{$dispute->reference}/messages", [
            'message' => 'I received the box but it was empty.',
        ])
        ->assertSuccessful()
        ->assertJsonPath('message', 'Message added successfully.');

    $this->withHeader('Authorization', "Bearer {$buyerToken}")
        ->post('/api/v1/disputes/'.$dispute->reference.'/evidence', [
            'file' => UploadedFile::fake()->image('evidence.jpg'),
        ])
        ->assertCreated()
        ->assertJsonPath('message', 'Evidence uploaded successfully.');

    $loadedDispute = $dispute->fresh();

    expect($loadedDispute)->not->toBeNull();
    expect($loadedDispute?->status)->toBe('open');
});

test('the seller can resolve a dispute to refund or release', function (): void {
    $seller = User::factory()->create();
    $buyer = User::factory()->create([
        'email' => 'ama@example.com',
    ]);

    $sellerToken = $seller->createToken('api')->plainTextToken;
    $buyerToken = $buyer->createToken('api')->plainTextToken;

    $createResponse = $this->withHeader('Authorization', "Bearer {$sellerToken}")
        ->postJson('/api/v1/transactions', [
            'item_name' => 'iPhone 14',
            'description' => 'Used',
            'currency' => 'GHS',
            'delivery_duration_days' => 2,
            'items' => [
                [
                    'name' => 'iPhone 14',
                    'description' => 'Used',
                    'quantity' => 1,
                    'unit_price' => 5000,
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
        ],
    ])->assertSuccessful();

    $this->withHeader('Authorization', "Bearer {$buyerToken}")
        ->postJson("/api/v1/transactions/{$reference}/disputes", [
            'reason' => 'Wrong model received.',
        ])
        ->assertCreated();

    $dispute = Dispute::query()->whereHas('transaction', function ($query) use ($reference): void {
        $query->where('reference', $reference);
    })->firstOrFail();

    $this->withHeader('Authorization', "Bearer {$sellerToken}")
        ->postJson("/api/v1/disputes/{$dispute->reference}/resolve", [
            'outcome' => 'refund',
            'resolution_notes' => 'Refund approved after evidence review.',
        ])
        ->assertSuccessful()
        ->assertJsonPath('message', 'Dispute resolved successfully.')
        ->assertJsonPath('data.status', 'resolved')
        ->assertJsonPath('data.outcome', 'refund');

    $this->assertDatabaseHas('transactions', [
        'reference' => $reference,
        'status' => 'refunded',
    ]);
});
