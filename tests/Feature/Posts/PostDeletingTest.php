<?php

use App\Models\Post;
use App\Models\User;

test('the post owner can delete their post', function () {
    // Arrange
    $owner = User::factory()->create();
    $post = Post::factory()->for($owner)->create();

    // Act
    $response = $this->actingAs($owner)->delete(route('post.destroy', $post));

    // Assert
    $response->assertRedirect(route('posts.index'));
    $this->assertDatabaseMissing('posts', ['id' => $post->id]);
});
