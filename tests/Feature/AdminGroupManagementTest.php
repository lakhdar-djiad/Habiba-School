<?php

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('admin can view manage groups page', function () {
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'English A1']);

    $this->actingAs($admin)
        ->get(route('admin.groups'))
        ->assertOk()
        ->assertSee('Gestion des Groupes')
        ->assertSee('English A1');
});

test('admin can create group and assign teacher and course', function () {
    $admin = User::factory()->create();
    $course = Course::factory()->create();
    $teacher = Teacher::create([
        'name' => 'Teacher One',
        'email' => 'teacher1@test.com',
        'phone' => '0555112233',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.groups.store'), [
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'capacity' => 25,
        ])
        ->assertRedirect();

    $group = CourseClass::query()->where('course_id', $course->id)->first();
    expect($group)->not->toBeNull();
    expect($group->teacher_id)->toBe($teacher->id);
    expect($group->capacity)->toBe(25);
});
