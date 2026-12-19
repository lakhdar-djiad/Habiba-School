<?php

use App\Models\User;

it('admin can open settings from the admin area and update profile details', function () {
    $admin = User::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.settings'))
        ->assertOk()
        ->assertSee('Paramètres Administrateur')
        ->assertSee(route('admin.settings'), false)
        ->assertDontSee('Upload New Photo')
        ->assertDontSee('Max size of 800K');

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), [
            'name' => 'Updated Admin',
            'email' => 'updated.admin@example.com',
            'phone' => '+213555222333',
            'preferred_language' => 'french',
            'bio' => 'Admin profile bio.',
        ])
        ->assertRedirect(route('admin.settings'))
        ->assertSessionHas('success');

    $admin->refresh();

    expect($admin->name)->toBe('Updated Admin');
    expect($admin->email)->toBe('updated.admin@example.com');
    expect($admin->phone)->toBe('+213555222333');
    expect($admin->preferred_language)->toBe('french');
    expect($admin->bio)->toBe('Admin profile bio.');
});
