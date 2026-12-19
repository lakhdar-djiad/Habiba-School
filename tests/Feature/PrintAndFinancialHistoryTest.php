<?php

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\EmployeePayment;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

function createAdminUserForPrintTests(): User
{
    return User::factory()->create();
}

test('admin can view printable A4 attendance sheet', function () {
    /** @var TestCase $this */
    $admin = createAdminUserForPrintTests();
    $course = Course::factory()->create(['name' => 'Allemand A1']);
    $teacher = Teacher::create(['name' => 'Prof Schmidt', 'email' => 'schmidt@test.com']);
    $group = CourseClass::factory()->create(['course_id' => $course->id, 'teacher_id' => $teacher->id]);

    $student = Student::factory()->create(['name' => 'Karim Benari']);
    $group->students()->attach($student->id, ['enrolled_at' => now()]);

    $response = $this->actingAs($admin)->get(route('admin.attendance.print', [
        'class_id' => $group->id,
        'date' => '2026-07-15',
    ]));

    $response->assertOk()
        ->assertSee("Feuille d'Émargement", false)
        ->assertSee('Allemand A1')
        ->assertSee('Karim Benari');
});

test('admin can view student thermal ticket receipt', function () {
    /** @var TestCase $this */
    $admin = createAdminUserForPrintTests();
    $student = Student::factory()->create(['name' => 'Amina Khelil']);

    $payment = TuitionPayment::create([
        'student_id' => $student->id,
        'recorded_by' => $admin->id,
        'amount' => 5000,
        'paid_on' => '2026-07-20',
        'method' => 'cash',
        'sessions_purchased' => 5,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.payments.ticket', $payment));

    $response->assertOk()
        ->assertSee('Habiba School')
        ->assertSee('REC-STU-')
        ->assertSee('Amina Khelil')
        ->assertSee('5,000 DA');
});

test('admin can view teacher thermal ticket receipt', function () {
    /** @var TestCase $this */
    $admin = createAdminUserForPrintTests();
    $teacher = Teacher::create(['name' => 'Mme Nacera', 'email' => 'nacera@test.com', 'commission_percentage' => 60]);

    $employeePayment = EmployeePayment::create([
        'employee_id' => $teacher->id,
        'recorded_by' => $admin->id,
        'total_sessions' => 12,
        'total_revenue' => 12000,
        'commission_percentage' => 60,
        'expected_salary' => 7200,
        'amount_paid' => 7200,
        'notes' => 'Règlement mensuel',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.employee-payments.ticket', $employeePayment));

    $response->assertOk()
        ->assertSee('Habiba School')
        ->assertSee('REC-EMP-')
        ->assertSee('Mme Nacera')
        ->assertSee('7,200 DA');
});

test('admin can view student profile show and printable A4 statement', function () {
    /** @var TestCase $this */
    $admin = createAdminUserForPrintTests();
    $student = Student::factory()->create(['name' => 'Walid Mansouri']);

    $showResponse = $this->actingAs($admin)->get(route('admin.students.show', $student));
    $showResponse->assertOk()
        ->assertSee('Walid Mansouri')
        ->assertSee('Séances Assistées')
        ->assertSee('Séances Payées');

    $printResponse = $this->actingAs($admin)->get(route('admin.students.print', $student));
    $printResponse->assertOk()
        ->assertSee('Relevé de Compte Élève')
        ->assertSee('Walid Mansouri');
});

test('admin can view teacher profile show and printable A4 statement', function () {
    /** @var TestCase $this */
    $admin = createAdminUserForPrintTests();
    $teacher = Teacher::create(['name' => 'Dr Farouk', 'email' => 'farouk@test.com', 'commission_percentage' => 50]);

    $showResponse = $this->actingAs($admin)->get(route('admin.teachers.show', $teacher));
    $showResponse->assertOk()
        ->assertSee('Dr Farouk')
        ->assertSee('Part Enseignant');

    $printResponse = $this->actingAs($admin)->get(route('admin.teachers.print', $teacher));
    $printResponse->assertOk()
        ->assertSee('Récapitulatif Financier Enseignant')
        ->assertSee('Dr Farouk');
});
