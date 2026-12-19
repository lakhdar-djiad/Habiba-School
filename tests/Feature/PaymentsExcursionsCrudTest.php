<?php

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\EmployeePayment;
use App\Models\Excursion;
use App\Models\ExcursionParticipant;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Support\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

test('editing and deleting a student payment recalculates balance, FIFO attendance grid, receipt, and accounting', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Maths', 'price_per_session' => 1000]);
    $group = CourseClass::create(['name' => 'Maths 1', 'course_id' => $course->id, 'capacity' => 20]);
    $student = Student::factory()->create(['name' => 'Amine Test', 'sessions_left' => 4]);
    $group->students()->attach($student->id, ['enrolled_at' => '2026-12-01']);

    Schedule::create([
        'class_id' => $group->id,
        'day_of_week' => 'wednesday',
        'start_time' => '14:00',
        'end_time' => '16:00',
    ]);

    // 4 attended Wednesdays in December 2026 (4000 DA due)
    foreach (['2026-12-02', '2026-12-09', '2026-12-16', '2026-12-23'] as $date) {
        AttendanceRecord::create([
            'class_id' => $group->id,
            'student_id' => $student->id,
            'date' => $date,
            'status' => 'present',
        ]);
    }

    $payment = TuitionPayment::create([
        'student_id' => $student->id,
        'class_id' => $group->id,
        'recorded_by' => $admin->id,
        'amount' => 4000,
        'paid_on' => now()->toDateString(),
        'method' => 'cash',
        'sessions_purchased' => 4,
    ]);

    $service = app(AttendanceScheduleService::class);
    $gridBefore = $service->buildMonthlyGridData($group, Carbon::parse('2026-12-23'), 1, '2026-12');
    expect($gridBefore['students'][0]['cells']['2026-12-23']['cell_state'])->toBe('present_paid');

    // Invalid negative/zero amount is rejected
    $this->actingAs($admin)
        ->patch(route('admin.payments.update', $payment), [
            'class_id' => $group->id,
            'amount' => 0,
            'sessions_purchased' => 2,
            'paid_on' => now()->toDateString(),
            'method' => 'cash',
        ])
        ->assertSessionHasErrors('amount');

    // Valid edit: correct from 4000 DA (4 sessions) -> 2000 DA (2 sessions) with note
    $this->actingAs($admin)
        ->patch(route('admin.payments.update', $payment), [
            'class_id' => $group->id,
            'amount' => 2000,
            'sessions_purchased' => 2,
            'paid_on' => now()->toDateString(),
            'method' => 'bank_transfer',
            'notes' => 'Erreur de saisie corrigée',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $student->refresh();
    $payment->refresh();

    // sessions_left delta: 4 + (2 - 4) = 2
    expect($student->sessions_left)->toBe(2);
    expect($payment->amount)->toBe(2000);
    expect($payment->notes)->toBe('Erreur de saisie corrigée');

    // Financials recalculated
    $fin = $student->calculateStudentFinancials();
    expect($fin['total_paid_amount'])->toBe(2000);
    expect($fin['remaining_due_amount'])->toBe(2000);
    expect($fin['unpaid_sessions'])->toBe(2);

    // FIFO grid coloration immediately reflects 2 paid + 2 unpaid
    $gridAfterEdit = $service->buildMonthlyGridData($group, Carbon::parse('2026-12-23'), 1, '2026-12');
    $cells = $gridAfterEdit['students'][0]['cells'];
    expect($cells['2026-12-02']['cell_state'])->toBe('present_paid');
    expect($cells['2026-12-09']['cell_state'])->toBe('present_paid');
    expect($cells['2026-12-16']['cell_state'])->toBe('present_unpaid');
    expect($cells['2026-12-23']['cell_state'])->toBe('present_unpaid');

    // Reprinted thermal receipt shows updated amount & remaining due
    $this->actingAs($admin)
        ->get(route('admin.payments.ticket', $payment))
        ->assertOk()
        ->assertSee('2,000 DA')
        ->assertSee('Baridi Mob');

    // Accounting page reflects updated 2,000 DA total
    $this->actingAs($admin)
        ->get(route('admin.accounting.index', ['period' => 'month']))
        ->assertOk()
        ->assertSee('2,000');

    // Delete the payment completely
    $this->actingAs($admin)
        ->delete(route('admin.payments.destroy', $payment))
        ->assertRedirect()
        ->assertSessionHas('success');

    $student->refresh();
    expect(TuitionPayment::find($payment->id))->toBeNull();
    expect($student->sessions_left)->toBe(0);
    expect($student->calculateStudentFinancials()['total_paid_amount'])->toBe(0);

    $gridAfterDelete = $service->buildMonthlyGridData($group, Carbon::parse('2026-12-23'), 1, '2026-12');
    expect($gridAfterDelete['students'][0]['cells']['2026-12-02']['cell_state'])->toBe('present_unpaid');
});

test('excursion edit (upcoming and past) handles price modes, participant fees, deletion without FK error, and accounting sync', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();

    // Past excursion with existing paid participant + expenses
    $pastExcursion = Excursion::create([
        'name' => 'Sortie Tipaza',
        'destination' => 'Tipaza',
        'date' => now()->subDays(5)->toDateString(),
        'price' => 3000,
        'bus_expense' => 1000,
        'insurance_expense' => 500,
        'other_expenses' => 0,
    ]);

    $p1 = ExcursionParticipant::create([
        'excursion_id' => $pastExcursion->id,
        'first_name' => 'Yacine',
        'last_name' => 'Brahimi',
        'phone' => '0550112233',
        'is_paid' => true,
        'paid_at' => now()->subDays(4),
    ]);

    // 1. Edit excursion price 3000 -> 4000 with price_mode=new_only: existing participant keeps 3000 DA!
    $this->actingAs($admin)
        ->patch(route('admin.excursions.update', $pastExcursion), [
            'name' => 'Sortie Tipaza Modifiée',
            'destination' => 'Ruines de Tipaza',
            'date' => now()->subDays(5)->toDateString(),
            'price' => 4000,
            'price_mode' => 'new_only',
            'details' => 'Départ 8h',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $pastExcursion->refresh();
    $p1->refresh();
    expect($pastExcursion->price)->toBe(4000);
    expect($p1->custom_price)->toBe(3000);
    expect($p1->effective_paid_amount)->toBe(3000);
    expect($p1->remaining_amount)->toBe(0);
    expect($pastExcursion->total_revenue)->toBe(3000);

    // 2. Edit excursion price 4000 -> 3500 with price_mode=recalculate_all: existing participant now has 500 DA remaining (partial)
    $this->actingAs($admin)
        ->patch(route('admin.excursions.update', $pastExcursion), [
            'name' => 'Sortie Tipaza Modifiée',
            'destination' => 'Ruines de Tipaza',
            'date' => now()->subDays(5)->toDateString(),
            'price' => 3500,
            'price_mode' => 'recalculate_all',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $p1->refresh();
    expect($p1->custom_price)->toBeNull();
    expect($p1->effective_paid_amount)->toBe(3000);
    expect($p1->remaining_amount)->toBe(500);
    expect($p1->payment_status)->toBe('partial');

    // 3. Edit individual participant on a PAST excursion: apply 500 DA discount -> becomes fully paid!
    $this->actingAs($admin)
        ->patch(route('admin.excursions.participants.update', $p1), [
            'first_name' => 'Yacine',
            'last_name' => 'Brahimi',
            'phone' => '0550112233',
            'custom_price' => 3500,
            'discount' => 500,
            'amount_paid' => 3000,
            'notes' => 'Remise fratrie',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $p1->refresh();
    expect($p1->discount)->toBe(500);
    expect($p1->expected_fee)->toBe(3000);
    expect($p1->remaining_amount)->toBe(0);
    expect($p1->payment_status)->toBe('paid');

    // Reject discount > base price
    $this->actingAs($admin)
        ->patch(route('admin.excursions.participants.update', $p1), [
            'first_name' => 'Yacine',
            'last_name' => 'Brahimi',
            'custom_price' => 3500,
            'discount' => 5000,
            'amount_paid' => 0,
        ])
        ->assertSessionHasErrors('discount');

    // Accounting includes excursion revenue (3000 DA) & expenses (1500 DA) -> net profit 1500 DA
    $accRes = $this->actingAs($admin)->get(route('admin.accounting.index', ['period' => 'month']));
    $accRes->assertOk()
        ->assertViewHas('excursionRecettes', 3000)
        ->assertViewHas('excursionDepenses', 1500)
        ->assertViewHas('beneficeNet', 1500);

    // 4. Delete PAST excursion with participants & payments: zero FK error, zero orphans, accounting back to 0!
    $this->actingAs($admin)
        ->delete(route('admin.excursions.destroy', $pastExcursion))
        ->assertRedirect(route('admin.excursions.index'))
        ->assertSessionHas('success');

    expect(Excursion::find($pastExcursion->id))->toBeNull();
    expect(ExcursionParticipant::where('excursion_id', $pastExcursion->id)->count())->toBe(0);

    $this->actingAs($admin)
        ->get(route('admin.accounting.index', ['period' => 'month']))
        ->assertOk()
        ->assertViewHas('excursionRecettes', 0)
        ->assertViewHas('excursionDepenses', 0)
        ->assertViewHas('beneficeNet', 0);
});

test('employee payment edit/delete and anti-blocking CRUD across classrooms, teachers, students, and groups work without 500 errors', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();

    // Teacher payout edit & delete
    $teacher = Teacher::create(['name' => 'Prof. Karim', 'email' => 'karim.crud@test.dz', 'commission_percentage' => 50]);
    $payout = EmployeePayment::create([
        'employee_id' => $teacher->id,
        'recorded_by' => $admin->id,
        'total_sessions' => 10,
        'total_revenue' => 10000,
        'commission_percentage' => 50,
        'expected_salary' => 5000,
        'amount_paid' => 4000,
        'notes' => 'Avance',
    ]);

    // Updating commission with amount_paid = 0 updates commission WITHOUT creating a 0 DA record
    $this->actingAs($admin)
        ->patch(route('admin.employee-payments.update', $teacher), [
            'commission_percentage' => 60,
            'amount_paid' => 0,
        ])
        ->assertRedirect(route('admin.employee-payments.index'))
        ->assertSessionHas('success');
    expect($teacher->fresh()->commission_percentage)->toBe(60);
    expect(EmployeePayment::where('employee_id', $teacher->id)->count())->toBe(1);

    // Edit existing payout record
    $this->actingAs($admin)
        ->patch(route('admin.employee-payments.record.update', $payout), [
            'amount_paid' => 2500,
            'notes' => 'Corrigé',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($payout->fresh()->amount_paid)->toBe(2500);

    // Delete payout record
    $this->actingAs($admin)
        ->delete(route('admin.employee-payments.record.destroy', $payout))
        ->assertRedirect()
        ->assertSessionHas('success');
    expect(EmployeePayment::find($payout->id))->toBeNull();

    // Classroom create/update capacity + safe delete block when linked to schedule
    $room = Room::create(['name' => 'Salle Test', 'capacity' => 20]);
    $this->actingAs($admin)
        ->patch(route('admin.classrooms.update', $room), ['name' => 'Salle Test 2', 'capacity' => 35])
        ->assertRedirect(route('admin.classrooms.index'));
    expect($room->fresh()->capacity)->toBe(35);

    $course = Course::factory()->create(['name' => 'Physique', 'price' => 1500, 'price_per_session' => 1500]);
    $group = CourseClass::create(['name' => 'Physique 1', 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'capacity' => 20]);
    Schedule::create(['class_id' => $group->id, 'room_id' => $room->id, 'day_of_week' => 'monday', 'start_time' => '09:00', 'end_time' => '11:00']);

    // Cannot delete room used in schedule -> clean flash error, no 500
    $this->actingAs($admin)
        ->delete(route('admin.classrooms.destroy', $room))
        ->assertRedirect(route('admin.classrooms.index'))
        ->assertSessionHas('error');

    // Cannot delete teacher assigned to group -> clean flash error, no 500
    $this->actingAs($admin)
        ->delete(route('admin.employees.teachers.destroy', $teacher))
        ->assertRedirect(route('admin.employees.index'))
        ->assertSessionHas('error');

    // Student without date_of_birth can still be edited cleanly
    $student = Student::factory()->create(['date_of_birth' => null, 'sessions_left' => 2]);
    $this->actingAs($admin)
        ->patch(route('admin.students.update', $student), [
            'name' => 'Nom Corrigé',
            'phone' => '0555001122',
            'sessions_left' => 3,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($student->fresh()->name)->toBe('Nom Corrigé');

    // Delete group cleanly in transaction, then room & teacher can be deleted without 500
    $this->actingAs($admin)->delete(route('admin.groups.destroy', $group))->assertRedirect();
    $this->actingAs($admin)->delete(route('admin.classrooms.destroy', $room))->assertRedirect()->assertSessionHas('success');
    $this->actingAs($admin)->delete(route('admin.employees.teachers.destroy', $teacher))->assertRedirect()->assertSessionHas('success');
});
