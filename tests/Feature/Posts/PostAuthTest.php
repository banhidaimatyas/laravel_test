<?php

use App\Models\Post;
use App\Models\User;

test('a guest is redirected to login when opening the create post page', function () {
    // Arrange
    // No user is authenticated.

    // Act
    $response = $this->get(route('posts.create'));

    // Assert
    $response->assertRedirect(route('login'));
});

test('a guest cannot create a post', function () {
    // Arrange
    $data = ['title' => 'Vendég post', 'body' => 'Vendég tartalom'];

    // Act
    $response = $this->post(route('posts.store'), $data);

    // Assert
    $response->assertStatus(302)->assertRedirect(route('login'));
    $this->assertDatabaseCount('posts', 0);
});

test('a guest cannot update a post', function () {
    // Arrange
    $post = Post::factory()->create();
    $data = ['title' => 'Vendég módosítás', 'body' => 'Vendég tartalom'];

    // Act
    $response = $this->put(route('post.update', $post), $data);

    // Assert
    $response->assertForbidden();
    $this->assertDatabaseHas('posts', $post->only('id', 'user_id', 'title', 'body'));
});

test('a guest cannot delete a post', function () {
    // Arrange
    $post = Post::factory()->create();

    // Act
    $response = $this->delete(route('post.destroy', $post));

    // Assert
    $response->assertForbidden();
    $this->assertDatabaseHas('posts', $post->only('id', 'user_id', 'title', 'body'));
});

test('another user cannot update someone elses post', function () {
    // Arrange
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $post = Post::factory()->for($owner)->create();

    // Act
    $response = $this->actingAs($otherUser)->put(route('post.update', $post), [
        'title' => 'Tiltott módosítás',
        'body' => 'Tiltott tartalom.',
    ]);

    // Assert
    $response->assertForbidden();
    $this->assertDatabaseHas('posts', $post->only('id', 'user_id', 'title', 'body'));
});

test('another user cannot delete someone elses post', function () {
    // Arrange
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $post = Post::factory()->for($owner)->create();

    // Act
    $response = $this->actingAs($otherUser)->delete(route('post.destroy', $post));

    // Assert
    $response->assertForbidden();
    $this->assertDatabaseHas('posts', ['id' => $post->id]);
});
