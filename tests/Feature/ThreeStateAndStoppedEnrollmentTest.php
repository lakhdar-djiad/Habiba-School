<?php

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Support\AttendanceScheduleService;
use App\Support\ExcelBackupExporter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(RefreshDatabase::class);

test('3-state attendance defaults to Vide with zero auto-absences and recalculates balance, FIFO, and teacher pay across Vide -> + -> - -> Vide', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Mathématiques 3AS', 'price_per_session' => 1500]);
    $teacher = Teacher::create(['name' => 'Nabil', 'email' => 'nabil@v2.dz', 'commission_percentage' => 50]);

    // Create decoy students first so student ID != group ID (verifies fixed pivot keys on CourseClass::students)
    Student::factory()->count(2)->create();

    $group = CourseClass::create([
        'name' => 'Maths 3AS 1',
        'course_id' => $course->id,
        'teacher_id' => $teacher->id,
        'capacity' => 20,
    ]);
    Schedule::create([
        'class_id' => $group->id,
        'day_of_week' => 'wednesday',
        'start_time' => '14:00',
        'end_time' => '16:00',
    ]);

    $student = Student::factory()->create(['name' => 'Amine', 'sessions_left' => 4]);
    $group->students()->attach($student->id, ['enrolled_at' => '2026-11-01', 'status' => 'active']);

    TuitionPayment::create([
        'student_id' => $student->id,
        'class_id' => $group->id,
        'recorded_by' => $admin->id,
        'amount' => 1500,
        'paid_on' => '2026-12-01',
        'method' => 'cash',
        'sessions_purchased' => 1,
    ]);

    $service = app(AttendanceScheduleService::class);
    $sessionDate = '2026-12-09'; // Wednesday (past/active relative to 2026-12-18)

    // 1. Default state is Vide (blank, no DB row, zero auto-absent, zero teacher pay)
    $payload = $service->buildAttendancePagePayload(Carbon::parse($sessionDate), $group->id, '2026-12', 1);
    $selected = $payload['selected_group'];

    expect($selected['students_count'])->toBe(1);
    expect($selected['present_count'])->toBe(0);
    expect($selected['absent_count'])->toBe(0);
    expect($selected['unmarked_count'])->toBe(1);
    expect($selected['daily_students'][0]['attendance_status'])->toBeNull();
    expect($selected['grid']['students'][0]['cells'][$sessionDate]['cell_state'])->toBe('empty');
    expect($selected['grid']['students'][0]['cells'][$sessionDate]['symbol'])->toBe('');
    expect(AttendanceRecord::count())->toBe(0);
    expect($teacher->calculateFinancials()['total_sessions'])->toBe(0);

    // 2. Vide -> + (present): creates row, decrements credit, marks paid (FIFO), counts teacher pay
    $resPresent = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => $sessionDate,
        'status' => 'present',
        'end_month' => '2026-12',
    ]);

    $resPresent->assertOk()
        ->assertJsonPath('status', 'present')
        ->assertJsonPath('sessions_left', 3)
        ->assertJsonPath("cells.{$sessionDate}.cell_state", 'present_paid')
        ->assertJsonPath("cells.{$sessionDate}.symbol", '+');

    expect(AttendanceRecord::count())->toBe(1);
    expect($teacher->calculateFinancials()['total_sessions'])->toBe(1);
    expect($teacher->calculateFinancials()['expected_salary'])->toBe(750);

    // 3. + (present) -> - (absent): updates row, refunds credit, removes teacher pay
    $resAbsent = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => $sessionDate,
        'status' => 'absent',
        'end_month' => '2026-12',
    ]);

    $resAbsent->assertOk()
        ->assertJsonPath('status', 'absent')
        ->assertJsonPath('sessions_left', 4)
        ->assertJsonPath("cells.{$sessionDate}.cell_state", 'absent')
        ->assertJsonPath("cells.{$sessionDate}.symbol", '-');

    expect(AttendanceRecord::count())->toBe(1);
    expect($teacher->calculateFinancials()['total_sessions'])->toBe(0);

    // 4. - (absent) -> Vide ('none'): deletes DB row, keeps credit=4, unmarked_count=1
    $resEmpty = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => $sessionDate,
        'status' => 'none',
        'end_month' => '2026-12',
    ]);

    $resEmpty->assertOk()
        ->assertJsonPath('status', null)
        ->assertJsonPath('sessions_left', 4)
        ->assertJsonPath("cells.{$sessionDate}.cell_state", 'empty')
        ->assertJsonPath("cells.{$sessionDate}.symbol", '');

    expect(AttendanceRecord::count())->toBe(0);

    // 5. Direct + (present) -> Vide ('none') (1-tap reset in Appel du jour) refunds credit + teacher pay
    $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => $sessionDate,
        'status' => 'present',
        'end_month' => '2026-12',
    ])->assertOk()->assertJsonPath('sessions_left', 3);

    $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => $sessionDate,
        'status' => 'none',
        'end_month' => '2026-12',
    ])->assertOk()
        ->assertJsonPath('status', null)
        ->assertJsonPath('sessions_left', 4)
        ->assertJsonPath("cells.{$sessionDate}.cell_state", 'empty');

    expect(AttendanceRecord::count())->toBe(0);
    expect($teacher->calculateFinancials()['total_sessions'])->toBe(0);
});

test('resetting a paid present session to Vide shifts FIFO payment coverage to the next attended session', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Anglais', 'price_per_session' => 1000]);
    $group = CourseClass::create(['name' => 'Anglais 1', 'course_id' => $course->id, 'capacity' => 20]);
    Schedule::create(['class_id' => $group->id, 'day_of_week' => 'wednesday', 'start_time' => '15:00', 'end_time' => '16:30']);

    $student = Student::factory()->create(['sessions_left' => 0]);
    $group->students()->attach($student->id, ['enrolled_at' => '2026-11-01', 'status' => 'active']);

    TuitionPayment::create([
        'student_id' => $student->id,
        'class_id' => $group->id,
        'recorded_by' => $admin->id,
        'amount' => 2000,
        'paid_on' => '2026-12-01',
        'method' => 'cash',
        'sessions_purchased' => 2,
    ]);

    foreach (['2026-12-02', '2026-12-09', '2026-12-16'] as $d) {
        AttendanceRecord::create([
            'class_id' => $group->id,
            'student_id' => $student->id,
            'date' => $d,
            'status' => 'present',
        ]);
    }

    // Reset 2026-12-02 from '+' to Vide -> 2026-12-16 becomes paid automatically!
    $res = $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => '2026-12-02',
        'status' => 'none',
        'end_month' => '2026-12',
    ]);

    $res->assertOk()
        ->assertJsonPath('status', null)
        ->assertJsonPath('cells.2026-12-02.cell_state', 'empty')
        ->assertJsonPath('cells.2026-12-09.cell_state', 'present_paid')
        ->assertJsonPath('cells.2026-12-16.cell_state', 'present_paid')
        ->assertJsonPath('financials.remaining_due_amount', 0);

    expect(AttendanceRecord::count())->toBe(2);
});

test('stopping and reactivating a student in group A does not affect group B and preserves all payments and attendance history', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $math = Course::factory()->create(['name' => 'Maths', 'price_per_session' => 1200]);
    $fr = Course::factory()->create(['name' => 'Français', 'price_per_session' => 1000]);

    $groupA = CourseClass::create(['name' => 'Maths 1', 'course_id' => $math->id, 'capacity' => 2]);
    $groupB = CourseClass::create(['name' => 'Français 1', 'course_id' => $fr->id, 'capacity' => 15]);
    Schedule::create(['class_id' => $groupA->id, 'day_of_week' => 'wednesday', 'start_time' => '14:00', 'end_time' => '15:30']);
    Schedule::create(['class_id' => $groupB->id, 'day_of_week' => 'wednesday', 'start_time' => '16:00', 'end_time' => '17:30']);

    $studentA = Student::factory()->create(['name' => 'Yasmine']);
    $studentB = Student::factory()->create(['name' => 'Karim']);

    $groupA->students()->attach($studentA->id, ['enrolled_at' => '2026-11-01', 'status' => 'active']);
    $groupA->students()->attach($studentB->id, ['enrolled_at' => '2026-11-01', 'status' => 'active']);
    $groupB->students()->attach($studentA->id, ['enrolled_at' => '2026-11-01', 'status' => 'active']);

    $payment = TuitionPayment::create([
        'student_id' => $studentA->id,
        'class_id' => $groupA->id,
        'recorded_by' => $admin->id,
        'amount' => 2400,
        'paid_on' => '2026-12-01',
        'method' => 'cash',
        'sessions_purchased' => 2,
    ]);

    $pastAttendance = AttendanceRecord::create([
        'class_id' => $groupA->id,
        'student_id' => $studentA->id,
        'date' => '2026-12-02',
        'status' => 'present',
    ]);

    // Stop studentA ONLY in groupA via AJAX JSON
    $stopRes = $this->actingAs($admin)->patchJson(
        route('admin.groups.students.status', ['group' => $groupA->id, 'student' => $studentA->id]),
        [
            'status' => 'stopped',
            'view_date' => '2026-12-09',
            'selected_class_id' => $groupA->id,
            'end_month' => '2026-12',
        ]
    );

    $stopRes->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('status', 'stopped')
        ->assertJsonPath('payload.selected_group.students_count', 1)
        ->assertJsonPath('payload.selected_group.stopped_students_count', 1);

    // Group A pivot is stopped with timestamp; Group B pivot stays active!
    $pivotA = DB::table('class_student')->where('class_id', $groupA->id)->where('student_id', $studentA->id)->first();
    $pivotB = DB::table('class_student')->where('class_id', $groupB->id)->where('student_id', $studentA->id)->first();

    expect($pivotA->status)->toBe('stopped');
    expect($pivotA->stopped_at)->not->toBeNull();
    expect($pivotB->status)->toBe('active');
    expect($pivotB->stopped_at)->toBeNull();

    // Payments & past attendance records are 100% preserved
    expect(TuitionPayment::find($payment->id))->not->toBeNull();
    expect(AttendanceRecord::find($pastAttendance->id))->not->toBeNull();

    // Daily call for groupA contains ONLY active studentB; stopped_students contains studentA
    $selectedA = $stopRes->json('payload.selected_group');
    expect(array_column($selectedA['daily_students'], 'id'))->toBe([$studentB->id]);
    expect(array_column($selectedA['stopped_students'], 'id'))->toBe([$studentA->id]);

    // Monthly register places active studentB first and stopped studentA at bottom with preserved '+' paid cell & blank new dates
    $gridStudents = $selectedA['grid']['students'];
    expect($gridStudents[0]['id'])->toBe($studentB->id);
    expect($gridStudents[0]['is_stopped'])->toBeFalse();
    expect($gridStudents[1]['id'])->toBe($studentA->id);
    expect($gridStudents[1]['is_stopped'])->toBeTrue();
    expect($gridStudents[1]['cells']['2026-12-02']['cell_state'])->toBe('present_paid');
    expect($gridStudents[1]['cells']['2026-12-09']['cell_state'])->toBe('empty');

    // Group B daily call still shows studentA as active
    $payloadB = app(AttendanceScheduleService::class)->buildAttendancePagePayload(Carbon::parse('2026-12-09'), $groupB->id);
    expect(array_column($payloadB['selected_group']['daily_students'], 'id'))->toBe([$studentA->id]);

    // Capacity frees up when studentA is stopped (capacity = 2, active = 1 -> studentC can enroll!)
    $studentC = Student::factory()->create(['name' => 'Rania']);
    $this->actingAs($admin)->post(route('admin.groups.enroll'), [
        'class_id' => $groupA->id,
        'student_id' => $studentC->id,
    ])->assertRedirect();
    expect($groupA->activeStudents()->count())->toBe(2);

    // Student profile & groups pages render cleanly with Arrêté badge
    $this->actingAs($admin)->get(route('admin.students.show', $studentA))->assertOk()->assertSee('Arrêté');
    $this->actingAs($admin)->get(route('admin.groups'))->assertOk()->assertSee('Arrêté');

    // Reactivate studentA in groupA via standard form PATCH
    $this->actingAs($admin)->patch(
        route('admin.groups.students.status', ['group' => $groupA->id, 'student' => $studentA->id]),
        ['status' => 'active']
    )->assertRedirect();

    $pivotAReactivated = DB::table('class_student')->where('class_id', $groupA->id)->where('student_id', $studentA->id)->first();
    expect($pivotAReactivated->status)->toBe('active');
    expect($pivotAReactivated->stopped_at)->toBeNull();
    expect($groupA->activeStudents()->count())->toBe(3);
});

test('print A4 sheet and Excel export display 3-state attendance and stopped enrollment status cleanly', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Physique', 'price_per_session' => 1000]);
    $group = CourseClass::create(['name' => 'Physique 1', 'course_id' => $course->id, 'capacity' => 20]);

    $sPresent = Student::factory()->create(['name' => 'Alice']);
    $sAbsent = Student::factory()->create(['name' => 'Bilal']);
    $sBlank = Student::factory()->create(['name' => 'Chaima']);
    $sStopped = Student::factory()->create(['name' => 'Djamel']);

    $group->students()->attach($sPresent->id, ['enrolled_at' => '2026-11-01', 'status' => 'active']);
    $group->students()->attach($sAbsent->id, ['enrolled_at' => '2026-11-01', 'status' => 'active']);
    $group->students()->attach($sBlank->id, ['enrolled_at' => '2026-11-01', 'status' => 'active']);
    $group->students()->attach($sStopped->id, ['enrolled_at' => '2026-11-01', 'status' => 'stopped', 'stopped_at' => now()]);

    AttendanceRecord::create(['class_id' => $group->id, 'student_id' => $sPresent->id, 'date' => '2026-12-09', 'status' => 'present']);
    AttendanceRecord::create(['class_id' => $group->id, 'student_id' => $sAbsent->id, 'date' => '2026-12-09', 'status' => 'absent']);

    // Print A4 renders Alice (+ Présent), Bilal (− Absent), Chaima (blank, NOT Absent), and omits Djamel (stopped with no record)
    $html = $this->actingAs($admin)
        ->get(route('admin.attendance.print', ['class_id' => $group->id, 'date' => '2026-12-09']))
        ->assertOk()
        ->getContent();

    expect($html)->toContain('Alice');
    expect($html)->toContain('Bilal');
    expect($html)->toContain('Chaima');
    expect($html)->not->toContain('Djamel');
    expect(substr_count($html, 'status-present'))->toBe(2); // 1 CSS rule + 1 badge
    expect(substr_count($html, 'status-absent'))->toBe(2);  // 1 CSS rule + 1 badge (NOT 2 badges!)

    // Excel export writes 6_Presences CSV and marks stopped group in 1_Etudiants CSV
    $exportDate = Carbon::parse('2099-01-15');
    $exportDir = ExcelBackupExporter::baseDirectory().DIRECTORY_SEPARATOR.'2099-01';

    try {
        $result = app(ExcelBackupExporter::class)->export($exportDate);
        $names = array_column($result['files'], 'name');
        expect($names)->toContain('6_Presences_2099-01-15.csv');

        $studentsCsv = (string) file_get_contents($exportDir.DIRECTORY_SEPARATOR.'1_Etudiants_2099-01-15.csv');
        expect($studentsCsv)->toContain('(Arrêté)');

        $attendanceCsv = (string) file_get_contents($exportDir.DIRECTORY_SEPARATOR.'6_Presences_2099-01-15.csv');
        expect($attendanceCsv)->toContain('Présent (+)');
        expect($attendanceCsv)->toContain('Absent (-)');
    } finally {
        if (File::isDirectory($exportDir)) {
            File::deleteDirectory($exportDir);
        }
    }
});

test('group students strictly follow FIFO enrollment order (class_student.id ASC) across attendance, groups, print A4, Excel, and stop/reactivate', function () {
    /** @var TestCase $this */
    $admin = User::factory()->create();
    $course = Course::factory()->create(['name' => 'Sciences', 'price_per_session' => 1000]);
    $group = CourseClass::create(['name' => 'Sciences 1', 'course_id' => $course->id, 'capacity' => 20]);
    Schedule::create(['class_id' => $group->id, 'day_of_week' => 'wednesday', 'start_time' => '14:00', 'end_time' => '16:00']);

    // Student A created FIRST (smaller students.id, alphabetically first "Adam")
    $studentA = Student::factory()->create(['name' => 'Adam']);
    // Student B created SECOND (larger students.id, alphabetically last "Zineb")
    $studentB = Student::factory()->create(['name' => 'Zineb']);

    // Same-second timestamp (simulating fast seeder): B joins FIRST, then A joins SECOND
    $sameTimestamp = '2026-12-01 10:00:00';
    $group->students()->attach($studentB->id, ['enrolled_at' => $sameTimestamp, 'status' => 'active']);
    $group->students()->attach($studentA->id, ['enrolled_at' => $sameTimestamp, 'status' => 'active']);

    // 1. B is #01 and A is #02 in model relation, Appel du jour, and Tableau mensuel
    expect($group->students()->pluck('students.name')->all())->toBe(['Zineb', 'Adam']);

    $service = app(AttendanceScheduleService::class);
    $payload1 = $service->buildAttendancePagePayload(Carbon::parse('2026-12-09'), $group->id, '2026-12', 1);
    $daily1 = $payload1['selected_group']['daily_students'];
    $grid1 = $payload1['selected_group']['grid']['students'];

    expect(array_column($daily1, 'name'))->toBe(['Zineb', 'Adam']);
    expect(array_column($daily1, 'number'))->toBe(['01', '02']);
    expect(array_column($grid1, 'name'))->toBe(['Zineb', 'Adam']);
    expect(array_column($grid1, 'number'))->toBe(['01', '02']);

    // 2. Enrolling a brand-new student C ("Amine") places C strictly at the bottom (#03)
    $studentC = Student::factory()->create(['name' => 'Amine']);
    $this->actingAs($admin)->post(route('admin.groups.enroll'), [
        'class_id' => $group->id,
        'student_id' => $studentC->id,
    ])->assertRedirect();

    $payload2 = $service->buildAttendancePagePayload(Carbon::parse('2026-12-09'), $group->id, '2026-12', 1);
    $daily2 = $payload2['selected_group']['daily_students'];
    $grid2 = $payload2['selected_group']['grid']['students'];

    expect(array_column($daily2, 'name'))->toBe(['Zineb', 'Adam', 'Amine']);
    expect(array_column($daily2, 'number'))->toBe(['01', '02', '03']);
    expect(array_column($grid2, 'name'))->toBe(['Zineb', 'Adam', 'Amine']);
    expect(array_column($grid2, 'number'))->toBe(['01', '02', '03']);

    // 3. Groups page modal JSON keeps exact FIFO order [Zineb (01), Adam (02), Amine (03)]
    $groupsHtml = $this->actingAs($admin)->get(route('admin.groups'))->assertOk()->getContent();
    $posZinebG = strpos($groupsHtml, '"name":"Zineb"');
    $posAdamG = strpos($groupsHtml, '"name":"Adam"');
    $posAmineG = strpos($groupsHtml, '"name":"Amine"');
    expect($posZinebG)->not->toBeFalse();
    expect($posZinebG)->toBeLessThan($posAdamG);
    expect($posAdamG)->toBeLessThan($posAmineG);

    // 4. Print A4 keeps exact FIFO order [Zineb (01), Adam (02), Amine (03)]
    $printHtml = $this->actingAs($admin)
        ->get(route('admin.attendance.print', ['class_id' => $group->id, 'date' => '2026-12-09']))
        ->assertOk()
        ->getContent();
    expect(strpos($printHtml, 'Zineb'))->toBeLessThan(strpos($printHtml, 'Adam'));
    expect(strpos($printHtml, 'Adam'))->toBeLessThan(strpos($printHtml, 'Amine'));

    // 5. Excel attendance export keeps exact FIFO order [Zineb, Adam, Amine]
    AttendanceRecord::create(['class_id' => $group->id, 'student_id' => $studentA->id, 'date' => '2026-12-09', 'status' => 'present']);
    AttendanceRecord::create(['class_id' => $group->id, 'student_id' => $studentB->id, 'date' => '2026-12-09', 'status' => 'present']);
    AttendanceRecord::create(['class_id' => $group->id, 'student_id' => $studentC->id, 'date' => '2026-12-09', 'status' => 'absent']);

    $exportDate = Carbon::parse('2099-02-15');
    $exportDir = ExcelBackupExporter::baseDirectory().DIRECTORY_SEPARATOR.'2099-02';
    try {
        app(ExcelBackupExporter::class)->export($exportDate);
        $csv = (string) file_get_contents($exportDir.DIRECTORY_SEPARATOR.'6_Presences_2099-02-15.csv');
        expect(strpos($csv, 'Zineb'))->toBeLessThan(strpos($csv, 'Adam'));
        expect(strpos($csv, 'Adam'))->toBeLessThan(strpos($csv, 'Amine'));
    } finally {
        if (File::isDirectory($exportDir)) {
            File::deleteDirectory($exportDir);
        }
    }

    // 6. Stopping Zineb groups her at bottom of grid, and reactivating restores her original #01 slot!
    $this->actingAs($admin)->patchJson(
        route('admin.groups.students.status', ['group' => $group->id, 'student' => $studentB->id]),
        ['status' => 'stopped', 'view_date' => '2026-12-09', 'selected_class_id' => $group->id]
    )->assertOk();

    $payloadStopped = $service->buildAttendancePagePayload(Carbon::parse('2026-12-09'), $group->id, '2026-12', 1);
    expect(array_column($payloadStopped['selected_group']['daily_students'], 'name'))->toBe(['Adam', 'Amine']);
    expect(array_column($payloadStopped['selected_group']['grid']['students'], 'name'))->toBe(['Adam', 'Amine', 'Zineb']);

    $this->actingAs($admin)->patchJson(
        route('admin.groups.students.status', ['group' => $group->id, 'student' => $studentB->id]),
        ['status' => 'active', 'view_date' => '2026-12-09', 'selected_class_id' => $group->id]
    )->assertOk();

    $payloadRestored = $service->buildAttendancePagePayload(Carbon::parse('2026-12-09'), $group->id, '2026-12', 1);
    expect(array_column($payloadRestored['selected_group']['daily_students'], 'name'))->toBe(['Zineb', 'Adam', 'Amine']);
    expect(array_column($payloadRestored['selected_group']['daily_students'], 'number'))->toBe(['01', '02', '03']);
    expect(array_column($payloadRestored['selected_group']['grid']['students'], 'name'))->toBe(['Zineb', 'Adam', 'Amine']);
});
