<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('an authenticated user can view their profile', function (): void {
    $user = User::factory()->create();
    $plainTextToken = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$plainTextToken}")
        ->getJson('/api/v1/profile')
        ->assertSuccessful()
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonPath('data.phone', null)
        ->assertJsonPath('data.country', null);
});

test('an authenticated user can update their profile', function (): void {
    $user = User::factory()->create();
    $plainTextToken = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$plainTextToken}")
        ->patchJson('/api/v1/profile', [
            'phone' => '0241234567',
            'avatar_url' => 'https://example.com/avatar.jpg',
            'address_line_one' => '12 Ring Road',
            'address_line_two' => 'Apartment 4',
            'city' => 'Accra',
            'region' => 'Greater Accra',
            'country' => 'Ghana',
        ])
        ->assertSuccessful()
        ->assertJsonPath('message', 'Profile updated successfully.')
        ->assertJsonPath('data.phone', '0241234567')
        ->assertJsonPath('data.city', 'Accra');

    $this->assertDatabaseHas('user_profiles', [
        'user_id' => $user->id,
        'phone' => '0241234567',
        'city' => 'Accra',
        'country' => 'Ghana',
    ]);
});
