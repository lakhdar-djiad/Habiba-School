<?php

use App\Models\User;

test('guests are redirected to the login page for dashboard', function () {
    $response = $this->get(route('admin.dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated admin is redirected from dashboard to attendance page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('admin.dashboard'));
    $response->assertRedirect(route('admin.attendance'));
});

test('authenticated admin can visit attendance page', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('admin.attendance'));
    $response->assertOk();
});
