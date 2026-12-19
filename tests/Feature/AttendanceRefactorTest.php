<?php

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Support\AttendanceScheduleService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(RefreshDatabase::class);

test('group display_name puts professor first in FR and AR, disambiguates only duplicates, and handles unassigned', function () {
    $math = Course::factory()->create(['name' => 'Mathématiques Bac']);
    $phys = Course::factory()->create(['name' => 'Physique 2AS']);

    $ahmed = Teacher::create(['name' => 'Prof. Ahmed Benali', 'email' => 'ahmed@test.dz']);
    $karim = Teacher::create(['name' => 'Karim Mansouri', 'email' => 'karim@test.dz']);

    $g1 = CourseClass::create(['name' => 'Mathématiques Bac 1', 'course_id' => $math->id, 'teacher_id' => $ahmed->id, 'capacity' => 25]);
    $g2 = CourseClass::create(['name' => 'Mathématiques Bac 2', 'course_id' => $math->id, 'teacher_id' => $ahmed->id, 'capacity' => 25]);
    $g3 = CourseClass::create(['name' => 'Physique 2AS 1', 'course_id' => $phys->id, 'teacher_id' => $karim->id, 'capacity' => 25]);
    $g4 = CourseClass::create(['name' => 'Physique 2AS 2', 'course_id' => $phys->id, 'teacher_id' => null, 'capacity' => 25]);

    $g1->load(['course', 'teacher']);
    $g2->load(['course', 'teacher']);
    $g3->load(['course', 'teacher']);
    $g4->load(['course', 'teacher']);

    // Duplicate (same teacher + same course): adds disambiguation suffix, no double "Prof."
    expect($g1->displayNameForLocale('fr'))->toBe('Prof. Ahmed Benali — Mathématiques Bac (#1)');
    expect($g2->displayNameForLocale('fr'))->toBe('Prof. Ahmed Benali — Mathématiques Bac (#2)');
    expect($g1->displayNameForLocale('ar'))->toBe('أ. Ahmed Benali — Mathématiques Bac (#1)');

    // Unique group: no redundant suffix
    expect($g3->displayNameForLocale('fr'))->toBe('Prof. Karim Mansouri — Physique 2AS');
    expect($g3->displayNameForLocale('ar'))->toBe('أ. Karim Mansouri — Physique 2AS');

    // Unassigned teacher fallback
    expect($g4->displayNameForLocale('fr'))->toBe('Physique 2AS — Sans prof');
    expect($g4->displayNameForLocale('ar'))->toBe('Physique 2AS — بدون أستاذ');

    // Clean pluralization
    expect(CourseClass::formatStudentCount(0, 'fr'))->toBe('0 élève');
    expect(CourseClass::formatStudentCount(1, 'fr'))->toBe('1 élève');
    expect(CourseClass::formatStudentCount(4, 'fr'))->toBe('4 élèves');
    expect(CourseClass::formatStudentCount(1, 'ar'))->toBe('تلميذ واحد');
    expect(CourseClass::formatStudentCount(2, 'ar'))->toBe('تلميذان');
    expect(CourseClass::formatStudentCount(5, 'ar'))->toBe('5 تلاميذ');
});

test('monthly register columns match exact scheduled days of the month chronologically', function () {
    $course = Course::factory()->create(['name' => 'Français BEM', 'price_per_session' => 1000]);
    $teacher = Teacher::create(['name' => 'Sarah', 'email' => 'sarah@test.dz']);
    $room = Room::create(['name' => 'Salle C', 'capacity' => 20]);
    $group = CourseClass::create(['name' => 'Français BEM 1', 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'capacity' => 20]);

    // Every Wednesday
    Schedule::create([
        'class_id' => $group->id,
        'room_id' => $room->id,
        'day_of_week' => 'wednesday',
        'start_time' => '15:00',
        'end_time' => '16:30',
    ]);

    $service = app(AttendanceScheduleService::class);
    $grid = $service->buildMonthlyGridData($group, Carbon::parse('2026-12-16'), 1, '2026-12');

    $decColumns = $grid['months'][0]['columns'];
    $dates = array_column($decColumns, 'date');
    $shortDates = array_column($decColumns, 'short_date');

    // December 2026 Wednesdays: 02, 09, 16, 23, 30
    expect($dates)->toBe(['2026-12-02', '2026-12-09', '2026-12-16', '2026-12-23', '2026-12-30']);
    expect($shortDates)->toBe(['02/12', '09/12', '16/12', '23/12', '30/12']);
});

test('extra session appears in day list and monthly grid and prevents duplicates', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Maths', 'price_per_session' => 1500]);
    $group = CourseClass::create(['name' => 'Maths 1', 'course_id' => $course->id, 'capacity' => 20]);

    Schedule::create([
        'class_id' => $group->id,
        'day_of_week' => 'wednesday',
        'start_time' => '15:00',
        'end_time' => '17:00',
    ]);

    // Add extra session on Friday 2026-12-11
    $res = $this->actingAs($admin)->postJson(route('admin.attendance.exceptions.extra'), [
        'class_id' => $group->id,
        'date' => '2026-12-11',
        'start_time' => '10:00',
        'end_time' => '12:00',
        'note' => 'Révision',
    ]);

    $res->assertCreated()
        ->assertJsonPath('success', true);

    $activeIds = array_column($res->json('payload.active_groups'), 'id');
    expect($activeIds)->toContain($group->id);

    // Appears chronologically between 09/12 and 16/12 in the monthly grid
    $grid = app(AttendanceScheduleService::class)->buildMonthlyGridData($group, Carbon::parse('2026-12-16'), 1, '2026-12');
    $dates = array_column($grid['months'][0]['columns'], 'date');
    expect($dates)->toBe(['2026-12-02', '2026-12-09', '2026-12-11', '2026-12-16', '2026-12-23', '2026-12-30']);

    $extraCol = collect($grid['months'][0]['columns'])->firstWhere('date', '2026-12-11');
    expect($extraCol['status'])->toBe('extra');

    // Duplicate extra on same date is rejected cleanly
    $dup = $this->actingAs($admin)->postJson(route('admin.attendance.exceptions.extra'), [
        'class_id' => $group->id,
        'date' => '2026-12-11',
    ]);
    $dup->assertStatus(422);
});

test('moved session disables old date with zero absences, enables new date, and blocks attendance on moved_out', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Physique', 'price_per_session' => 1200]);
    $teacher = Teacher::create(['name' => 'Karim', 'email' => 'karim@phys.dz', 'commission_percentage' => 50]);
    $group = CourseClass::create(['name' => 'Physique 1', 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'capacity' => 20]);
    $student = Student::factory()->create(['sessions_left' => 4]);
    $group->students()->attach($student->id, ['enrolled_at' => '2026-11-01']);

    Schedule::create([
        'class_id' => $group->id,
        'day_of_week' => 'wednesday',
        'start_time' => '14:00',
        'end_time' => '16:00',
    ]);

    // Move Wednesday 2026-12-09 -> Thursday 2026-12-10
    $moveRes = $this->actingAs($admin)->postJson(route('admin.attendance.exceptions.move'), [
        'class_id' => $group->id,
        'original_date' => '2026-12-09',
        'target_date' => '2026-12-10',
        'note' => 'Jour férié',
    ]);

    $moveRes->assertCreated()->assertJsonPath('success', true);
    expect(ScheduleException::count())->toBe(2);

    $service = app(AttendanceScheduleService::class);

    // Old date: not in active_groups, appears in inactive_exceptions
    $oldDay = $service->getGroupsForDate(Carbon::parse('2026-12-09'));
    expect(array_column($oldDay['active_groups'], 'id'))->not->toContain($group->id);
    expect(array_column($oldDay['inactive_exceptions'], 'id'))->toContain($group->id);

    // New date: appears in active_groups as moved_in
    $newDay = $service->getGroupsForDate(Carbon::parse('2026-12-10'));
    expect(array_column($newDay['active_groups'], 'id'))->toContain($group->id);

    // Monthly grid: 2026-12-09 has cell_state=moved_out (NO absent '-', not clickable), 2026-12-10 is active & blank ('empty') by default
    $grid = $service->buildMonthlyGridData($group, Carbon::parse('2026-12-16'), 1, '2026-12');
    $stRow = $grid['students'][0];
    expect($stRow['cells']['2026-12-09']['cell_state'])->toBe('moved_out');
    expect($stRow['cells']['2026-12-09']['symbol'])->toBe('');
    expect($stRow['cells']['2026-12-09']['clickable'])->toBeFalse();
    expect($stRow['cells']['2026-12-10']['cell_state'])->toBe('empty');
    expect($stRow['cells']['2026-12-10']['symbol'])->toBe('');
    expect($stRow['cells']['2026-12-10']['clickable'])->toBeTrue();

    // Toggling attendance on moved_out date is strictly blocked (422)
    $blocked = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => '2026-12-09',
        'status' => 'present',
    ]);
    $blocked->assertStatus(422);

    // Toggling attendance on moved_in date works and updates balance + teacher pay
    $ok = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => '2026-12-10',
        'status' => 'present',
    ]);
    $ok->assertOk()->assertJsonPath('sessions_left', 3);

    expect($teacher->calculateFinancials()['total_sessions'])->toBe(1);
    expect($teacher->calculateFinancials()['total_revenue'])->toBe(1200);

    // Deleting the moved_in exception while a student is marked present is blocked (422)
    $movedInId = $moveRes->json('moved_in_id');
    $delBlocked = $this->actingAs($admin)->deleteJson(route('admin.attendance.exceptions.destroy', ['exception' => $movedInId]));
    $delBlocked->assertStatus(422);

    // Unmark present, then deleting removes BOTH linked exceptions cleanly
    $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => '2026-12-10',
        'status' => 'absent',
    ])->assertOk();

    $this->actingAs($admin)->deleteJson(route('admin.attendance.exceptions.destroy', ['exception' => $movedInId]))
        ->assertOk()
        ->assertJsonPath('success', true);

    expect(ScheduleException::count())->toBe(0);
});

test('paid vs unpaid cell coloration follows real payment packs across months and updates live on toggle', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Anglais', 'price_per_session' => 1000]);
    $group = CourseClass::create(['name' => 'Anglais 1', 'course_id' => $course->id, 'capacity' => 20]);
    $student = Student::factory()->create(['sessions_left' => 0]);
    $group->students()->attach($student->id, ['enrolled_at' => '2026-11-01']);

    Schedule::create([
        'class_id' => $group->id,
        'day_of_week' => 'wednesday',
        'start_time' => '16:00',
        'end_time' => '17:30',
    ]);

    // Paid a 4-session pack (crosses November -> December)
    TuitionPayment::create([
        'student_id' => $student->id,
        'class_id' => $group->id,
        'recorded_by' => $admin->id,
        'amount' => 4000,
        'paid_on' => '2026-11-18',
        'method' => 'cash',
        'sessions_purchased' => 4,
    ]);

    // Student attends 5 Wednesdays: 18/11, 25/11, 02/12, 09/12 (4 paid) + 16/12 (5th -> unpaid)
    foreach (['2026-11-18', '2026-11-25', '2026-12-02', '2026-12-09', '2026-12-16'] as $d) {
        AttendanceRecord::create([
            'class_id' => $group->id,
            'student_id' => $student->id,
            'date' => $d,
            'status' => 'present',
        ]);
    }

    $service = app(AttendanceScheduleService::class);
    $grid = $service->buildMonthlyGridData($group, Carbon::parse('2026-12-16'), 2, '2026-12');
    $cells = $grid['students'][0]['cells'];

    expect($cells['2026-11-18']['cell_state'])->toBe('present_paid');
    expect($cells['2026-11-25']['cell_state'])->toBe('present_paid');
    expect($cells['2026-12-02']['cell_state'])->toBe('present_paid');
    expect($cells['2026-12-09']['cell_state'])->toBe('present_paid');
    expect($cells['2026-12-16']['cell_state'])->toBe('present_unpaid');

    // Unmarking 2026-11-18 shifts the 4th paid session to 2026-12-16 immediately in JSON response!
    $toggleRes = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => '2026-11-18',
        'status' => 'absent',
        'end_month' => '2026-12',
    ]);

    $toggleRes->assertOk()
        ->assertJsonPath('cells.2026-11-18.cell_state', 'absent')
        ->assertJsonPath('cells.2026-12-16.cell_state', 'present_paid')
        ->assertJsonPath('financials.remaining_due_amount', 0);
});

test('no regression on attendance page, groups, schedule, timetable hub, payments, and print A4', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Maths Bac', 'price_per_session' => 1500]);
    $teacher = Teacher::create(['name' => 'Nabil', 'email' => 'nabil@test.dz']);
    $group = CourseClass::create(['name' => 'Maths Bac 1', 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'capacity' => 25]);
    $student = Student::factory()->create(['name' => 'Sami']);
    $group->students()->attach($student->id, ['enrolled_at' => now()]);
    Schedule::create(['class_id' => $group->id, 'day_of_week' => 'saturday', 'start_time' => '09:00', 'end_time' => '11:00']);

    $this->actingAs($admin)->get(route('admin.attendance'))
        ->assertOk()
        ->assertDontSee('Imprimer la feuille de présence')
        ->assertDontSee('Imprimer A4');
    $this->actingAs($admin)->getJson(route('admin.attendance.data', ['date' => '2026-12-12', 'group' => $group->id]))
        ->assertOk()
        ->assertJsonPath('selected_group.display_name', 'Prof. Nabil — Maths Bac');
    $this->actingAs($admin)->get(route('admin.groups'))->assertOk()->assertSee('Prof. Nabil — Maths Bac');
    $this->actingAs($admin)->get(route('admin.schedule.index'))->assertOk()->assertSee('Prof. Nabil — Maths Bac');
    $this->actingAs($admin)->get(route('admin.schedule.timetable-hub', ['mode' => 'classes', 'class_id' => $group->id]))->assertOk()->assertSee('Prof. Nabil — Maths Bac');
    $this->actingAs($admin)->get(route('admin.payments'))->assertOk()->assertSee('Prof. Nabil — Maths Bac');
    $this->actingAs($admin)->get(route('admin.attendance.print', ['class_id' => $group->id, 'date' => '2026-12-12']))
        ->assertOk()
        ->assertSee('Prof. Nabil — Maths Bac');
});
