<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

test('a user can register and receive an api token', function (): void {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Ama Boateng',
        'email' => 'ama@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('data.user.email', 'ama@example.com')
        ->assertJsonStructure([
            'message',
            'data' => [
                'user' => ['id', 'name', 'email', 'email_verified_at', 'created_at', 'updated_at'],
                'token',
            ],
        ]);

    $this->assertDatabaseHas('users', [
        'email' => 'ama@example.com',
    ]);

    $this->assertDatabaseCount('personal_access_tokens', 1);
});

test('a user can log in and receive an api token', function (): void {
    $user = User::factory()->create([
        'password' => 'password123',
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response
        ->assertSuccessful()
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonStructure([
            'message',
            'data' => [
                'user' => ['id', 'name', 'email', 'email_verified_at', 'created_at', 'updated_at'],
                'token',
            ],
        ]);

    $this->assertDatabaseCount('personal_access_tokens', 1);
});

test('an authenticated user can view their profile', function (): void {
    $user = User::factory()->create();
    $plainTextToken = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$plainTextToken}")
        ->getJson('/api/v1/auth/me')
        ->assertSuccessful()
        ->assertJsonPath('data.user.email', $user->email);
});

test('an authenticated user can log out and revoke the active token', function (): void {
    $user = User::factory()->create();
    $plainTextToken = $user->createToken('api')->plainTextToken;

    $this->withHeader('Authorization', "Bearer {$plainTextToken}")
        ->postJson('/api/v1/auth/logout')
        ->assertSuccessful()
        ->assertJsonPath('message', 'Logged out successfully.');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('a user can request a password reset link', function (): void {
    Notification::fake();

    $user = User::factory()->create();

    $this->postJson('/api/v1/auth/forgot-password', [
        'email' => $user->email,
    ])
        ->assertSuccessful()
        ->assertJsonStructure(['message']);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('a user can reset their password using a valid token', function (): void {
    $user = User::factory()->create([
        'password' => 'password123',
    ]);

    $user->createToken('api');

    $token = Password::broker()->createToken($user);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => $user->email,
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ])
        ->assertSuccessful()
        ->assertJsonStructure(['message']);

    expect(Hash::check('newpassword123', $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseCount('personal_access_tokens', 0);
});
