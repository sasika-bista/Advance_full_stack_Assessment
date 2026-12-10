<?php

use App\Models\User;

test('authenticated user can retrieve their own categories', function () {
    $user = User::factory()->create();

    $user->categories()->createMany([
        ['name' => 'Study'],
        ['name' => 'Work'],
    ]);

    $response = $this->actingAs($user)
        ->getJson('/api/categories');

    $response->assertStatus(200)
        ->assertJsonCount(2, 'categories')
        ->assertJsonFragment(['name' => 'Study'])
        ->assertJsonFragment(['name' => 'Work']);
});