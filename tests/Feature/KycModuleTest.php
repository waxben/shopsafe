<?php

use App\Models\KycVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

test('an authenticated user can view an empty kyc status', function (): void {
    $user = User::factory()->create();
    $plainTextToken = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$plainTextToken}")
        ->getJson('/api/v1/kyc')
        ->assertSuccessful()
        ->assertJsonPath('data', null);
});

test('an authenticated user can submit kyc documents', function (): void {
    Storage::fake('public');

    $user = User::factory()->create();
    $plainTextToken = $user->createToken('api')->plainTextToken;

    $selfie = UploadedFile::fake()->image('selfie.jpg');
    $idFront = UploadedFile::fake()->image('id-front.jpg');
    $idBack = UploadedFile::fake()->image('id-back.jpg');

    $this->withHeader('Authorization', "Bearer {$plainTextToken}")
        ->postJson('/api/v1/kyc', [
            'full_name' => 'Ama Boateng',
            'phone' => '0241234567',
            'ghana_card_number' => 'GHA12345678',
            'address_line_one' => '12 Ring Road',
            'address_line_two' => 'Apartment 4',
            'city' => 'Accra',
            'region' => 'Greater Accra',
            'country' => 'Ghana',
            'selfie' => $selfie,
            'id_front' => $idFront,
            'id_back' => $idBack,
        ])
        ->assertCreated()
        ->assertJsonPath('message', 'KYC submitted successfully.')
        ->assertJsonPath('data.full_name', 'Ama Boateng')
        ->assertJsonPath('data.status', 'pending');

    $kycVerification = KycVerification::query()->where('user_id', $user->id)->first();

    expect($kycVerification)->not->toBeNull();
    expect($kycVerification?->selfie_path)->not->toBeEmpty();

    Storage::disk('public')->assertExists($kycVerification->selfie_path);
    Storage::disk('public')->assertExists($kycVerification->id_front_path);
    Storage::disk('public')->assertExists($kycVerification->id_back_path);
});

test('an authenticated user cannot resubmit approved kyc', function (): void {
    Storage::fake('public');

    $user = User::factory()->create();
    $plainTextToken = $user->createToken('api')->plainTextToken;

    KycVerification::factory()->create([
        'user_id' => $user->id,
        'status' => 'approved',
    ]);

    $this->withHeader('Authorization', "Bearer {$plainTextToken}")
        ->postJson('/api/v1/kyc', [
            'full_name' => 'Ama Boateng',
            'phone' => '0241234567',
            'ghana_card_number' => 'GHA12345678',
            'address_line_one' => '12 Ring Road',
            'address_line_two' => 'Apartment 4',
            'city' => 'Accra',
            'region' => 'Greater Accra',
            'country' => 'Ghana',
            'selfie' => UploadedFile::fake()->image('selfie.jpg'),
            'id_front' => UploadedFile::fake()->image('id-front.jpg'),
            'id_back' => UploadedFile::fake()->image('id-back.jpg'),
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('kyc');
});
