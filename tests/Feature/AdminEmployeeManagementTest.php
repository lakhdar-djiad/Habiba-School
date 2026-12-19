<?php

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

function createApprovedAdminUser(): User
{
    return User::factory()->create();
}

test('admin can open manage employees page', function () {
    /** @var TestCase $this */
    $admin = createApprovedAdminUser();

    $response = $this->actingAs($admin)->get(route('admin.employees.index'));

    $response->assertOk();
    $response->assertSee('Gestion des Enseignants');
});

test('admin can create and update teacher', function () {
    /** @var TestCase $this */
    $admin = createApprovedAdminUser();

    $this->actingAs($admin)
        ->post(route('admin.employees.teachers.store'), [
            'name' => 'Dr Sofia Rossi',
            'email' => 'sofia.teacher@example.com',
            'phone' => '0555-300-300',
            'preferred_language' => 'french',
            'bio' => 'Language specialist',
        ])
        ->assertRedirect(route('admin.employees.index'));

    $teacher = Teacher::query()->where('email', 'sofia.teacher@example.com')->first();
    expect($teacher)->not->toBeNull();
    expect($teacher->preferred_language)->toBe('french');

    $this->actingAs($admin)
        ->patch(route('admin.employees.teachers.update', $teacher), [
            'name' => 'Dr Sofia Rossi Updated',
            'email' => 'sofia.updated@example.com',
            'phone' => '0555-400-400',
            'preferred_language' => 'arabic',
            'bio' => 'Updated bio',
        ])
        ->assertRedirect(route('admin.employees.index'));

    $teacher->refresh();
    expect($teacher->name)->toBe('Dr Sofia Rossi Updated');
    expect($teacher->email)->toBe('sofia.updated@example.com');
    expect($teacher->preferred_language)->toBe('arabic');
});

test('admin cannot delete teacher assigned to a class group', function () {
    /** @var TestCase $this */
    $admin = createApprovedAdminUser();

    $teacher = Teacher::create([
        'name' => 'Dr Sofia Rossi',
        'email' => 'sofia.teacher@example.com',
        'status' => 'active',
    ]);

    $course = Course::factory()->create(['name' => 'French B1']);
    CourseClass::factory()->create([
        'course_id' => $course->id,
        'teacher_id' => $teacher->id,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.employees.teachers.destroy', $teacher))
        ->assertRedirect(route('admin.employees.index'))
        ->assertSessionHas('error');
});
