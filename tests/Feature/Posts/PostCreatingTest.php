<?php

use App\Models\User;

test('an authenticated user can create a post', function () {
    // Arrange
    $client = asUser();

    // Act
    $response = $client->post(route('posts.store'), [
        'title' => 'Új tesztpost',
        'body' => 'Tesztpost tartalma.',
    ]);

    // Assert
    $response->assertRedirect(route('posts.index'));
    $this->assertDatabaseHas('posts', [
        'title' => 'Új tesztpost',
        'body' => 'Tesztpost tartalma.',
    ]);
});

test('post creation validation errors are returned', function (array $payload, string $errorField) {
    // Arrange
    $user = User::factory()->create();

    // Act
    $response = $this->actingAs($user)->from(route('posts.create'))->post(route('posts.store'), $payload);

    // Assert
    $response
        ->assertRedirect(route('posts.create'))
        ->assertSessionHasErrors($errorField);

    $this->assertDatabaseCount('posts', 0);
})->with('postValidationData');
