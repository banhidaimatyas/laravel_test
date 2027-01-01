<?php

use App\Models\Post;
use App\Models\User;

test('the post owner can update their post', function () {
    // Arrange
    $owner = User::factory()->create();
    $post = Post::factory()->for($owner)->create();

    // Act
    $response = $this->actingAs($owner)->put(route('post.update', $post), [
        'title' => 'Módosított cím',
        'body' => 'Módosított tartalom.',
    ]);

    // Assert
    $response->assertRedirect(route('post.show', $post));
    $this->assertDatabaseHas('posts', [
        'id' => $post->id,
        'title' => 'Módosított cím',
        'body' => 'Módosított tartalom.',
    ]);
});
