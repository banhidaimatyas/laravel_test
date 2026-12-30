<?php

use App\Models\Post;

test('a guest can open the posts page and see database posts', function () {
    // Arrange
    $post = Post::factory()->create(['title' => 'Látható tesztpost']);

    // Act
    $response = $this->get(route('posts.index'));

    // Assert
    $response
        ->assertOk()
        ->assertViewIs('posts.index')
        ->assertSee('Látható tesztpost')
        ->assertSee(\Illuminate\Support\Str::limit($post->body, 100))
        ->assertSee($post->user->name)
        ->assertViewHas('posts', fn ($posts) => $posts->contains($post));
});

test('all database posts are returned on the posts page', function () {
    // Arrange
    $posts = Post::factory()->count(5)->create();

    // Act
    $firstPage = $this->get(route('posts.index'));
    $secondPage = $this->get(route('posts.index', ['page' => 2]));

    // Assert
    $firstPage->assertOk()->assertViewIs('posts.index');
    $secondPage->assertOk()->assertViewIs('posts.index');

    $returnedIds = collect($firstPage->viewData('posts')->items())
        ->merge($secondPage->viewData('posts')->items())
        ->pluck('id')
        ->sort()
        ->values();

    expect($returnedIds->all())->toBe($posts->pluck('id')->sort()->values()->all());
});

test('posts pagination uses the configured page size', function () {
    // Arrange
    Post::factory()->count(15)->create();

    // Act
    $firstPage = $this->get(route('posts.index'));
    $secondPage = $this->get(route('posts.index', ['page' => 2]));
    $fourthPage = $this->get(route('posts.index', ['page' => 4]));

    // Assert
    expect($firstPage->status())->toBe(200);
    expect($firstPage->viewData('posts'))->toHaveCount(4);
    expect($secondPage->status())->toBe(200);
    expect($secondPage->viewData('posts'))->toHaveCount(4);
    expect($fourthPage->status())->toBe(200);
    expect($fourthPage->viewData('posts'))->toHaveCount(3);
});
