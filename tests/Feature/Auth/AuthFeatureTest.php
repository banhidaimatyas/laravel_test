<?php

use App\Models\User;

test('a valid registration creates a user and authenticates them', function () {
    // Arrange
    $payload = [
        'name' => 'Teszt Elek',
        'email' => 'teszt@example.com',
        'password' => 'jelszo123',
        'password_confirmation' => 'jelszo123',
    ];

    // Act
    $response = $this->post(route('register.store'), $payload);

    // Assert
    $response->assertRedirect(route('home'));
    $this->assertDatabaseHas('users', [
        'name' => 'Teszt Elek',
        'email' => 'teszt@example.com',
    ]);
    $this->assertAuthenticated();
});

test('a valid login authenticates an existing user', function () {
    // Arrange
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'jelszo123',
    ]);

    // Act
    $response = $this->post(route('login.store'), [
        'email' => 'login@example.com',
        'password' => 'jelszo123',
    ]);

    // Assert
    $response->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
});

test('invalid login credentials return an email error', function () {
    // Arrange
    User::factory()->create([
        'email' => 'login@example.com',
        'password' => 'jelszo123',
    ]);

    // Act
    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => 'login@example.com',
        'password' => 'rossz-jelszo',
    ]);

    // Assert
    $response
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});
