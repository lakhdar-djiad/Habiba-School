<?php

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Student;
use App\Models\TuitionPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

test('admin can record attendance and sessions credit decrements correctly', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();

    $course = Course::factory()->create(['price' => 5000, 'price_per_session' => 1000]);
    $class = CourseClass::factory()->create(['course_id' => $course->id]);
    $student = Student::factory()->create(['sessions_left' => 5]);

    $class->students()->attach($student->id, ['enrolled_at' => now()]);

    // Mark present
    $response = $this->actingAs($admin)->post(route('admin.attendance.store'), [
        'class_id' => $class->id,
        'date' => '2026-06-29',
        'attendance' => [$student->id],
    ]);

    $response->assertRedirect();
    $student->refresh();
    expect($student->sessions_left)->toBe(4);

    // Resubmitting same attendance doesn't double-decrement & maintains single record (anti-duplicate)
    $response = $this->actingAs($admin)->post(route('admin.attendance.store'), [
        'class_id' => $class->id,
        'date' => '2026-06-29',
        'attendance' => [$student->id],
    ]);

    $student->refresh();
    expect($student->sessions_left)->toBe(4);
    expect(AttendanceRecord::where('class_id', $class->id)->where('student_id', $student->id)->where('date', '2026-06-29 00:00:00')->count())->toBe(1);

    // Mark absent (refunds session credit)
    $response = $this->actingAs($admin)->post(route('admin.attendance.store'), [
        'class_id' => $class->id,
        'date' => '2026-06-29',
        'attendance' => [],
    ]);

    $student->refresh();
    expect($student->sessions_left)->toBe(5);
});

test('admin can toggle student attendance instantly via AJAX with anti duplicate guarantee', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();

    $course = Course::factory()->create(['price_per_session' => 1200]);
    $class = CourseClass::factory()->create(['course_id' => $course->id]);
    $student = Student::factory()->create(['sessions_left' => 10]);

    $class->students()->attach($student->id, ['enrolled_at' => now()]);

    // Instant AJAX toggle to present
    $response = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $class->id,
        'student_id' => $student->id,
        'date' => '2026-08-17',
        'status' => 'present',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'status' => 'present',
            'student_id' => $student->id,
            'sessions_left' => 9,
            'message' => 'Enregistré ✓',
        ]);

    // Ensure only 1 attendance record exists (anti-duplicate)
    expect(AttendanceRecord::where('class_id', $class->id)->where('student_id', $student->id)->where('date', '2026-08-17 00:00:00')->count())->toBe(1);

    // Toggling back to absent via AJAX refunds session
    $response2 = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $class->id,
        'student_id' => $student->id,
        'date' => '2026-08-17',
        'status' => 'absent',
    ]);

    $response2->assertOk()->assertJson(['sessions_left' => 10]);
    expect(AttendanceRecord::where('class_id', $class->id)->where('student_id', $student->id)->where('date', '2026-08-17 00:00:00')->count())->toBe(1);
});

test('student financial calculation correctly reflects attended sessions and partial or full payments', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['price_per_session' => 1000]);
    $class = CourseClass::factory()->create(['course_id' => $course->id]);
    $student = Student::factory()->create(['sessions_left' => 0]);

    $class->students()->attach($student->id, ['enrolled_at' => now()]);

    // Student attends 3 sessions
    AttendanceRecord::create(['class_id' => $class->id, 'student_id' => $student->id, 'date' => '2026-08-01', 'status' => 'present']);
    AttendanceRecord::create(['class_id' => $class->id, 'student_id' => $student->id, 'date' => '2026-08-02', 'status' => 'present']);
    AttendanceRecord::create(['class_id' => $class->id, 'student_id' => $student->id, 'date' => '2026-08-03', 'status' => 'present']);

    $financials1 = $student->calculateStudentFinancials();
    expect($financials1['attended_sessions'])->toBe(3);
    expect($financials1['total_due_amount'])->toBe(3000);
    expect($financials1['total_paid_amount'])->toBe(0);
    expect($financials1['remaining_due_amount'])->toBe(3000);

    // Student makes a partial payment of 2000 DA (2 sessions)
    TuitionPayment::create([
        'student_id' => $student->id,
        'recorded_by' => $admin->id,
        'amount' => 2000,
        'paid_on' => '2026-08-04',
        'method' => 'cash',
        'sessions_purchased' => 2,
    ]);

    $financials2 = $student->calculateStudentFinancials();
    expect($financials2['total_paid_amount'])->toBe(2000);
    expect($financials2['paid_sessions'])->toBe(2);
    expect($financials2['unpaid_sessions'])->toBe(1);
    expect($financials2['remaining_due_amount'])->toBe(1000);

    // Student completes full payment of remaining 1000 DA
    TuitionPayment::create([
        'student_id' => $student->id,
        'recorded_by' => $admin->id,
        'amount' => 1000,
        'paid_on' => '2026-08-05',
        'method' => 'cash',
        'sessions_purchased' => 1,
    ]);

    $financials3 = $student->calculateStudentFinancials();
    expect($financials3['total_paid_amount'])->toBe(3000);
    expect($financials3['remaining_due_amount'])->toBe(0);
    expect($financials3['unpaid_sessions'])->toBe(0);
});
