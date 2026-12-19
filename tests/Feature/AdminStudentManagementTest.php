<?php

use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

function createAdminForStudentTests(): User
{
    return User::factory()->create();
}

test('admin can view manage students page with creation button', function () {
    /** @var TestCase $this */
    $admin = createAdminForStudentTests();

    $this->actingAs($admin)
        ->get(route('admin.students.index'))
        ->assertOk()
        ->assertSee('Gestion des Étudiants')
        ->assertSee('+ Nouvel Élève');
});

test('admin can create student and enroll directly in a group', function () {
    /** @var TestCase $this */
    $admin = createAdminForStudentTests();

    $course = Course::factory()->create(['name' => 'Maths Intensive']);
    $group = CourseClass::factory()->create([
        'course_id' => $course->id,
        'capacity' => 20,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.students.store'), [
        'name' => 'Yacine Bensalem',
        'phone' => '0550112233',
        'email' => 'yacine@test.com',
        'date_of_birth' => '2005-04-12',
        'sessions_left' => 5,
        'group_id' => $group->id,
    ]);

    $response->assertRedirect(route('admin.students.index'));
    $response->assertSessionHas('success', 'Élève ajouté avec succès.');

    $student = Student::where('email', 'yacine@test.com')->first();
    expect($student)->not->toBeNull();
    expect($student->name)->toBe('Yacine Bensalem');
    expect($student->phone)->toBe('0550112233');
    expect($student->sessions_left)->toBe(5);

    // Verify enrollment in class group
    expect($student->enrolledClasses->pluck('id'))->toContain($group->id);
});

test('admin can create student with auto generated email if empty', function () {
    /** @var TestCase $this */
    $admin = createAdminForStudentTests();

    $response = $this->actingAs($admin)->post(route('admin.students.store'), [
        'name' => 'Lina Cherif',
        'phone' => '0660998877',
        'email' => '',
        'sessions_left' => 0,
    ]);

    $response->assertRedirect(route('admin.students.index'));

    $student = Student::where('name', 'Lina Cherif')->first();
    expect($student)->not->toBeNull();
    expect($student->email)->toContain('@habibaschool.com');
});
