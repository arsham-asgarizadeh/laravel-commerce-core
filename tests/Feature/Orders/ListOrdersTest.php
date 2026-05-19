<?php

use App\Domains\Orders\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists only the authenticated users orders', function () {
    $userA = User::factory()->create();
    $userB = User::factory()->create();

    Order::factory()->count(3)->create(['user_id' => $userA->id]);
    Order::factory()->count(2)->create(['user_id' => $userB->id]);

    $this->actingAs($userA)
        ->getJson('/api/v1/orders')
        ->assertOk()
        ->assertJsonCount(3, 'data');
});

it('returns 401 for unauthenticated requests', function () {
    $this->getJson('/api/v1/orders')->assertUnauthorized();
});

it('returns paginated results', function () {
    $user = actingAsUser();

    Order::factory()->count(20)->create(['user_id' => $user->id]);

    $response = $this->getJson('/api/v1/orders')->assertOk();

    expect($response->json('data'))->toHaveCount(15)
        ->and($response->json('meta.total'))->toBe(20);
});
