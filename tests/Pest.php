<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

function asUser()
{
    $user = User::factory()->create();

    return test()->actingAs($user);
}
