<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('registers a new user and returns a token', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

    $this->assertDatabaseHas('users', ['email' => 'john@example.com']);
});

it('rejects registration with a duplicate email', function () {
    User::factory()->create(['email' => 'existing@example.com']);

    $this->postJson('/api/v1/auth/register', [
        'name' => 'Jane',
        'email' => 'existing@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

it('logs in with valid credentials', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => Hash::make('Password123!'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'user@example.com',
        'password' => 'Password123!',
    ])->assertOk()
        ->assertJsonStructure(['token', 'user']);
});

it('rejects login with wrong password', function () {
    User::factory()->create([
        'email' => 'user@example.com',
        'password' => Hash::make('correct-password'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'user@example.com',
        'password' => 'wrong-password',
    ])->assertUnauthorized();
});

it('logs out and revokes the token', function () {
    $user = User::factory()->create();
    $accessToken = $user->createToken('auth-token');
    $token = $accessToken->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/v1/auth/logout')
        ->assertNoContent();

    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $accessToken->accessToken->id]);

    Auth::forgetGuards();

    $this->withToken($token)
        ->getJson('/api/v1/orders')
        ->assertUnauthorized();
});
