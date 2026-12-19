<?php

declare(strict_types=1);

use App\Models\AttendanceRecord;
use App\Models\Course;
use App\Models\CourseClass;
use App\Models\Room;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TuitionPayment;
use App\Models\User;
use App\Support\AttendanceScheduleService;
use App\Support\EmployeePaymentService;
use App\Support\MonthlyAutoBackupService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

uses(RefreshDatabase::class);

function makeProdTestAdmin(): User
{
    return User::factory()->create();
}

test('1. student payments default silently to cash without method selector and paginate cleanly', function () {
    /** @var TestCase $this */
    $admin = makeProdTestAdmin();
    $teacher = Teacher::create(['name' => 'Prof Amine', 'email' => 'amine@test.dz', 'status' => 'active', 'commission_percentage' => 40]);
    $course = Course::factory()->create(['name' => 'Maths 3AS', 'price_per_session' => 500, 'price' => 2000]);
    $group = CourseClass::factory()->create(['name' => 'G1', 'course_id' => $course->id, 'teacher_id' => $teacher->id]);
    $student = Student::create([
        'name' => 'Yacine Benali',
        'email' => 'yacine@test.dz',
        'sessions_left' => 0,
        'status' => 'active',
    ]);
    $group->students()->attach($student->id);

    // Page renders without method <select>, without target="_blank", and with stacked Save + Print buttons
    $page = $this->actingAs($admin)->get(route('admin.payments'));
    $page->assertOk();
    $page->assertDontSee('<select name="method"', false);
    $page->assertDontSee('target="_blank"', false);
    $page->assertSee('data-stu-save-btn', false);
    $page->assertSee('data-stu-print-btn', false);
    $page->assertSee('Enregistrer');
    $page->assertSee('Imprimer reçu');

    // AJAX POST without method defaults to 'cash', returns ticket_url with autoprint=0, student_row, history_entry & kpis
    $ajaxRes = $this->actingAs($admin)->postJson(route('admin.payments.store'), [
        'student_id' => $student->id,
        'class_id' => $group->id,
        'amount' => 2000,
        'sessions_purchased' => 4,
        'include_kpis' => true,
    ]);
    $ajaxRes->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('student_row.amount_paid', 2000)
        ->assertJsonPath('kpis.total_collected', 2000);
    expect($ajaxRes->json('ticket_url'))->toContain('autoprint=0');

    $payment = TuitionPayment::query()->latest('id')->firstOrFail();
    expect($payment->method)->toBe('cash');
    expect((int) $payment->amount)->toBe(2000);
    expect((int) $payment->sessions_purchased)->toBe(4);
    expect((int) $student->fresh()->sessions_left)->toBe(4);

    // Thermal receipt with autoprint=0 does NOT auto-trigger window.print() nor contain window.close()
    $ticketPage = $this->actingAs($admin)->get(route('admin.payments.ticket', ['payment' => $payment->id, 'autoprint' => 0]));
    $ticketPage->assertOk();
    $ticketPage->assertDontSee('window.onload', false);
    $ticketPage->assertDontSee('window.close()', false);

    // PATCH without method also keeps/defaults to 'cash'
    $this->actingAs($admin)->patch(route('admin.payments.update', $payment), [
        'class_id' => $group->id,
        'amount' => 1500,
        'sessions_purchased' => 3,
        'paid_on' => now()->toDateString(),
        'notes' => 'Correction saisie',
    ])->assertRedirect();

    $payment->refresh();
    expect($payment->method)->toBe('cash');
    expect((int) $payment->amount)->toBe(1500);
    expect((int) $student->fresh()->sessions_left)->toBe(3);
});

test('2. teacher payments preserve 0% commission for director, place Save & Receipt before Details, and show Back button', function () {
    /** @var TestCase $this */
    $admin = makeProdTestAdmin();

    // Director with 0% commission (must NEVER fallback to 50%)
    $director = Teacher::create([
        'name' => 'كعواش حبيبة',
        'email' => 'habiba@school.dz',
        'status' => 'active',
        'commission_percentage' => 0,
    ]);
    $normalTeacher = Teacher::create([
        'name' => 'Prof Karim',
        'email' => 'karim@school.dz',
        'status' => 'active',
        'commission_percentage' => 40,
    ]);

    $course = Course::factory()->create(['name' => 'Sciences', 'price_per_session' => 500, 'price' => 2000]);
    $dirGroup = CourseClass::factory()->create(['name' => 'DirG1', 'course_id' => $course->id, 'teacher_id' => $director->id]);
    $karimGroup = CourseClass::factory()->create(['name' => 'KarimG1', 'course_id' => $course->id, 'teacher_id' => $normalTeacher->id]);

    $student = Student::create(['name' => 'Sara Ali', 'email' => 'sara@school.dz', 'sessions_left' => 4, 'status' => 'active']);
    $dirGroup->students()->attach($student->id);
    $karimGroup->students()->attach($student->id);

    $today = now()->toDateString();
    AttendanceRecord::create(['class_id' => $dirGroup->id, 'student_id' => $student->id, 'date' => $today, 'status' => 'present']);
    AttendanceRecord::create(['class_id' => $karimGroup->id, 'student_id' => $student->id, 'date' => $today, 'status' => 'present']);

    // Verify Teacher::calculateFinancials() directly
    $dirFin = $director->calculateFinancials();
    expect($dirFin['commission_percentage'])->toBe(0);
    expect($dirFin['total_revenue'])->toBe(500);
    expect($dirFin['expected_salary'])->toBe(0);

    $karimFin = $normalTeacher->calculateFinancials();
    expect($karimFin['commission_percentage'])->toBe(40);
    expect($karimFin['total_revenue'])->toBe(500);
    expect($karimFin['expected_salary'])->toBe(200);

    // Verify batched EmployeePaymentService::overview() matches exactly
    $overview = app(EmployeePaymentService::class)->overview('all', '');
    $dirRow = $overview['rows']->first(fn (array $r): bool => $r['employee']->id === $director->id);
    $karimRow = $overview['rows']->first(fn (array $r): bool => $r['employee']->id === $normalTeacher->id);

    expect($dirRow['commission_percentage'])->toBe(0);
    expect($dirRow['expected_salary'])->toBe(0);
    expect($karimRow['commission_percentage'])->toBe(40);
    expect($karimRow['expected_salary'])->toBe(200);

    // Verify /employee-payments: commission is strictly READ-ONLY (no input), NO target="_blank", stacked Save + Print BEFORE Details
    $page = $this->actingAs($admin)->get(route('admin.employee-payments.index'));
    $page->assertOk();
    $page->assertDontSee('name="commission_percentage"', false);
    $page->assertDontSee('target="_blank"', false);
    $page->assertSee('0 %');
    $page->assertSee('40 %');
    $html = $page->getContent();
    $posSave = strpos($html, 'data-emp-save-btn');
    $posPrint = strpos($html, 'data-emp-print-btn');
    $posDetails = strpos($html, route('admin.employee-payment.show', $director));
    expect($posSave)->not->toBeFalse();
    expect($posPrint)->not->toBeFalse();
    expect($posDetails)->not->toBeFalse();
    expect($posSave)->toBeLessThan($posPrint);
    expect($posPrint)->toBeLessThan($posDetails);

    // Verify AJAX teacher payment saves cleanly without opening any tab & rejects 0 DA
    $this->actingAs($admin)
        ->patchJson(route('admin.employee-payments.update', $normalTeacher), ['amount_paid' => 0])
        ->assertUnprocessable();

    $empAjax = $this->actingAs($admin)
        ->patchJson(route('admin.employee-payments.update', $normalTeacher), ['amount_paid' => 150]);
    $empAjax->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('row.amount_paid', 150)
        ->assertJsonPath('row.remaining', 50)
        ->assertJsonPath('totals.total_paid', 150);
    expect($empAjax->json('ticket_url'))->toContain('autoprint=0');

    // Verify teacher thermal ticket with autoprint=0 does NOT double-print nor call window.close()
    $empPayId = $empAjax->json('payment_id');
    $empTicket = $this->actingAs($admin)->get(route('admin.employee-payments.ticket', ['employeePayment' => $empPayId, 'autoprint' => 0]));
    $empTicket->assertOk();
    $empTicket->assertDontSee('window.onload', false);
    $empTicket->assertDontSee('window.close()', false);

    // Verify Teachers page displays 0% (NOT 50%!) and preserves 0% on edit
    $teachersPage = $this->actingAs($admin)->get(route('admin.employees.index'));
    $teachersPage->assertOk();
    $teachersPage->assertSee('data-commission-percentage="0"', false);
    $this->actingAs($admin)->patch(route('admin.employees.teachers.update', $director), [
        'name' => 'كعواش حبيبة',
        'email' => 'habiba@school.dz',
        'commission_percentage' => 0,
    ])->assertRedirect(route('admin.employees.index'));
    expect((int) $director->fresh()->commission_percentage)->toBe(0);

    // Verify Back button & iframe print button on details page
    $detailsPage = $this->actingAs($admin)->get(route('admin.employee-payment.show', $normalTeacher));
    $detailsPage->assertOk();
    $detailsPage->assertSee('Précédent / Retour');
    $detailsPage->assertSee('window.printThermalReceipt', false);
});

test('3 & 4 & 5. attendance starts with all-groups hidden, supports day-group auto-collapse, and Quick Pay AJAX updates FIFO live', function () {
    /** @var TestCase $this */
    $admin = makeProdTestAdmin();
    $teacher = Teacher::create(['name' => 'Prof Nadia', 'email' => 'nadia@test.dz', 'status' => 'active', 'commission_percentage' => 40]);
    $course = Course::factory()->create(['name' => 'Français', 'price_per_session' => 500, 'price' => 2000]);
    $group = CourseClass::factory()->create(['name' => 'FR-1', 'course_id' => $course->id, 'teacher_id' => $teacher->id]);
    $student = Student::create(['name' => 'Amir Khelifi', 'email' => 'amir@test.dz', 'sessions_left' => 0, 'status' => 'active']);
    $group->students()->attach($student->id);

    $today = now()->startOfDay();
    $daySlug = strtolower($today->englishDayOfWeek);
    Schedule::create([
        'class_id' => $group->id,
        'day_of_week' => $daySlug,
        'start_time' => '10:00',
        'end_time' => '11:30',
    ]);

    // Attendance page starts with "Tous les groupes" hidden by default & includes collapse + quick pay split controls (no window.open)
    $page = $this->actingAs($admin)->get(route('admin.attendance', ['date' => $today->toDateString()]));
    $page->assertOk();
    $page->assertSee('att-groups-hidden', false);
    $page->assertSee('btn-toggle-day-groups', false);
    $page->assertSee('quickPayModal', false);
    $page->assertSee('qpay-print-btn', false);
    $page->assertSee('window.printThermalReceipt', false);
    $page->assertDontSee('window.open(', false);
    $page->assertSee('closeSelectedGroup', false);

    // Mark student present (unpaid initially)
    AttendanceRecord::create([
        'class_id' => $group->id,
        'student_id' => $student->id,
        'date' => $today->toDateString(),
        'status' => 'present',
    ]);

    // Quick Pay AJAX from Appel du jour (no method sent -> defaults to 'cash')
    $monthKey = $today->format('Y-m');
    $jsonRes = $this->actingAs($admin)
        ->postJson(route('admin.payments.store'), [
            'student_id' => $student->id,
            'class_id' => $group->id,
            'amount' => 1000,
            'sessions_purchased' => 2,
            'start_month' => $monthKey,
            'end_month' => $monthKey,
        ]);

    $jsonRes->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('sessions_left', 2)
        ->assertJsonPath('cells.'.$today->toDateString().'.payment_state', 'paid');

    expect($jsonRes->json('ticket_url'))->toContain('/ticket');
    expect(TuitionPayment::query()->latest('id')->first()->method)->toBe('cash');

    // Existing attendance record was NOT lost or modified
    expect(
        AttendanceRecord::query()
            ->where('class_id', $group->id)
            ->where('student_id', $student->id)
            ->whereDate('date', $today->toDateString())
            ->where('status', 'present')
            ->exists()
    )->toBeTrue();
});

test('6. optional schedules and zero conflict blocking work seamlessly, and unscheduled groups get 4 default weekly columns', function () {
    /** @var TestCase $this */
    $admin = makeProdTestAdmin();
    $teacher = Teacher::create(['name' => 'Prof Samir', 'email' => 'samir@test.dz', 'status' => 'active', 'commission_percentage' => 40]);
    $room = Room::factory()->create(['name' => 'Salle 1']);
    $course = Course::factory()->create(['name' => 'Physique', 'price_per_session' => 500, 'price' => 2000]);
    $groupA = CourseClass::factory()->create(['name' => 'PHY-A', 'course_id' => $course->id, 'teacher_id' => $teacher->id]);
    $groupB = CourseClass::factory()->create(['name' => 'PHY-B', 'course_id' => $course->id, 'teacher_id' => $teacher->id]);
    $unscheduled = CourseClass::factory()->create(['name' => 'PHY-FLEX', 'course_id' => $course->id, 'teacher_id' => $teacher->id]);

    // 6a. Overlapping room + teacher + time MUST succeed without any error!
    $this->actingAs($admin)->post(route('admin.schedule.store'), [
        'class_id' => $groupA->id,
        'room_id' => $room->id,
        'day_of_week' => 'saturday',
        'start_time' => '10:00',
        'end_time' => '12:00',
    ])->assertRedirect(route('admin.schedule.index'))->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.schedule.store'), [
        'class_id' => $groupB->id,
        'room_id' => $room->id,
        'day_of_week' => 'saturday',
        'start_time' => '10:30',
        'end_time' => '12:30',
    ])->assertRedirect(route('admin.schedule.index'))->assertSessionHasNoErrors();

    expect(Schedule::query()->count())->toBe(2);

    // 6b. Partial schedule (only day, no times, no room) & empty schedule succeed cleanly
    $this->actingAs($admin)->post(route('admin.schedule.store'), [
        'class_id' => $groupA->id,
        'day_of_week' => 'monday',
        'start_time' => '',
        'end_time' => '',
        'room_id' => '',
    ])->assertRedirect(route('admin.schedule.index'))->assertSessionHasNoErrors();

    $this->actingAs($admin)->post(route('admin.schedule.store'), [
        'class_id' => $unscheduled->id,
        'day_of_week' => '',
        'start_time' => '',
        'end_time' => '',
        'room_id' => '',
    ])->assertRedirect(route('admin.schedule.index'))->assertSessionHasNoErrors();

    // 6c. Unscheduled group has 4 default weekly columns in Tableau mensuel (FR + AR)
    $student = Student::create(['name' => 'Mehdi Ouali', 'email' => 'mehdi@test.dz', 'sessions_left' => 4, 'status' => 'active']);
    $unscheduled->students()->attach($student->id);

    $service = app(AttendanceScheduleService::class);
    $month = now()->format('Y-m');
    $monthNum = now()->format('m');

    app()->setLocale('fr');
    $gridFr = $service->buildMonthlyGridData($unscheduled, now(), 1, $month);
    expect($gridFr['has_fixed_schedule'])->toBeFalse();
    expect($gridFr['months'][0]['columns'])->toHaveCount(4);
    expect(collect($gridFr['months'][0]['columns'])->pluck('short_date')->all())->toBe([
        'Sem 1/'.$monthNum,
        'Sem 2/'.$monthNum,
        'Sem 3/'.$monthNum,
        'Sem 4/'.$monthNum,
    ]);

    app()->setLocale('ar');
    $gridAr = $service->buildMonthlyGridData($unscheduled, now(), 1, $month);
    expect(collect($gridAr['months'][0]['columns'])->pluck('short_date')->all())->toBe([
        'أسبوع 1/'.$monthNum,
        'أسبوع 2/'.$monthNum,
        'أسبوع 3/'.$monthNum,
        'أسبوع 4/'.$monthNum,
    ]);
    app()->setLocale('fr');

    // Marking attendance on week 1 of unscheduled group works via standard toggle endpoint!
    $week1Date = $gridFr['months'][0]['columns'][0]['date'];
    $this->actingAs($admin)->postJson(route('admin.attendance.toggle'), [
        'class_id' => $unscheduled->id,
        'student_id' => $student->id,
        'date' => $week1Date,
        'status' => 'present',
    ])->assertOk()->assertJsonPath('status', 'present');

    // Adding a 5th extra session adds a 5th column seamlessly
    $fifthDate = now()->format('Y-m').'-28';
    $this->actingAs($admin)->postJson(route('admin.attendance.exceptions.extra'), [
        'class_id' => $unscheduled->id,
        'date' => $fifthDate,
    ])->assertCreated();

    $gridAfterExtra = $service->buildMonthlyGridData($unscheduled->fresh(), now(), 1, $month);
    expect($gridAfterExtra['months'][0]['columns'])->toHaveCount(5);
    expect(collect($gridAfterExtra['months'][0]['columns'])->pluck('date')->contains($fifthDate))->toBeTrue();
});

test('7. group edit modal manages 0, 1, or multiple schedules atomically and attendance reflects multi-slot groups', function () {
    /** @var TestCase $this */
    $admin = makeProdTestAdmin();
    $teacher = Teacher::create(['name' => 'Prof Salma', 'email' => 'salma@test.dz', 'status' => 'active', 'commission_percentage' => 40]);
    $room = Room::factory()->create(['name' => 'Salle 2']);
    $course = Course::factory()->create(['name' => 'Anglais', 'price_per_session' => 500, 'price' => 2000]);
    $group = CourseClass::factory()->create(['name' => 'ANG-2', 'course_id' => $course->id, 'teacher_id' => $teacher->id]);

    // Add 2 weekly slots (Saturday + Wednesday) via PATCH /groups/{group}
    $this->actingAs($admin)->patch(route('admin.groups.update', $group), [
        'name' => 'ANG-2',
        'course_id' => $course->id,
        'teacher_id' => $teacher->id,
        'capacity' => 25,
        'schedules_submitted' => '1',
        'schedules' => [
            ['day_of_week' => 'saturday', 'start_time' => '09:00', 'end_time' => '10:30', 'room_id' => $room->id],
            ['day_of_week' => 'wednesday', 'start_time' => '', 'end_time' => '', 'room_id' => ''],
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    $group->refresh();
    expect($group->schedules()->count())->toBe(2);

    // Check AttendanceScheduleService shows this group on BOTH Saturday and Wednesday
    $service = app(AttendanceScheduleService::class);
    $saturday = Carbon::parse('2026-10-03'); // Saturday
    $wednesday = Carbon::parse('2026-10-07'); // Wednesday

    $satDay = $service->getGroupsForDate($saturday);
    $wedDay = $service->getGroupsForDate($wednesday);
    expect(collect($satDay['active_groups'])->pluck('id')->contains($group->id))->toBeTrue();
    expect(collect($wedDay['active_groups'])->pluck('id')->contains($group->id))->toBeTrue();

    // Update slot 1 and remove slot 2 via PATCH /groups/{group}
    $firstSchedule = $group->schedules()->orderBy('id')->firstOrFail();
    $this->actingAs($admin)->patch(route('admin.groups.update', $group), [
        'name' => 'ANG-2',
        'course_id' => $course->id,
        'teacher_id' => $teacher->id,
        'capacity' => 25,
        'schedules_submitted' => '1',
        'schedules' => [
            ['id' => $firstSchedule->id, 'day_of_week' => 'sunday', 'start_time' => '14:00', 'end_time' => '15:30', 'room_id' => $room->id],
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect($group->schedules()->count())->toBe(1);
    expect($group->schedules()->first()->day_of_week)->toBe('sunday');
});

test('8 & 10. logout and Excel backup moved from sidebar to settings, and offline monthly auto-backup runs once per month', function () {
    /** @var TestCase $this */
    $admin = makeProdTestAdmin();

    // Sidebar no longer contains Logout form or Excel Backup button
    $attendanceRes = $this->actingAs($admin)->get(route('admin.attendance'));
    $attendanceRes->assertOk();
    $attendanceRes->assertDontSee('action="'.route('logout').'"', false);
    $attendanceRes->assertDontSee('action="'.route('admin.backups.excel').'"', false);
    $attendanceRes->assertSee(route('admin.settings'), false);

    // Settings contains BOTH Excel Backup and Logout Confirmation Modal
    $settingsRes = $this->actingAs($admin)->get(route('admin.settings'));
    $settingsRes->assertOk();
    $settingsRes->assertSee('Sauvegardes &amp; Export Excel', false);
    $settingsRes->assertSee('Sauvegarde mensuelle automatique activée', false);
    $settingsRes->assertSee('logoutConfirmModal', false);
    $settingsRes->assertSee('action="'.route('logout').'"', false);

    // Offline Monthly Auto-Backup Service creates previous month CSVs once, then no-ops immediately
    $service = app(MonthlyAutoBackupService::class);
    $prevMonth = now()->subMonthNoOverflow()->format('Y-m');
    $backupDir = base_path('backups/excel/'.$prevMonth);
    $markerFile = storage_path('app/backups_monthly_checked.txt');
    $lockFile = storage_path('app/backups_monthly_auto.lock');

    $hadBackupDir = File::isDirectory($backupDir);
    $hadMarker = File::exists($markerFile);
    $origMarker = $hadMarker ? File::get($markerFile) : null;

    try {
        if ($hadBackupDir) {
            File::deleteDirectory($backupDir);
        }
        if ($hadMarker) {
            File::delete($markerFile);
        }

        // First call creates backup for previous month
        $firstResult = $service->runIfDue();
        expect($firstResult)->toBeArray();
        expect($firstResult['month'])->toBe($prevMonth);
        expect(count($firstResult['files']))->toBe(6);
        expect(File::isDirectory($backupDir))->toBeTrue();
        expect(trim((string) File::get($markerFile)))->toBe(now()->format('Y-m'));

        // Second call immediately skips (fast path returns null)
        $secondResult = $service->runIfDue();
        expect($secondResult)->toBeNull();
    } finally {
        // Leave workspace 100% clean
        if (! $hadBackupDir && File::isDirectory($backupDir)) {
            File::deleteDirectory($backupDir);
        }
        if ($hadMarker && $origMarker !== null) {
            File::put($markerFile, $origMarker);
        } elseif (File::exists($markerFile)) {
            File::delete($markerFile);
        }
        if (File::exists($lockFile)) {
            File::delete($lockFile);
        }
    }
});

test('9. performance audit: bounded query counts without N+1 across main pages and lazy movable-dates endpoint', function () {
    /** @var TestCase $this */
    $admin = makeProdTestAdmin();
    $room = Room::factory()->create(['name' => 'Salle A']);
    $course = Course::factory()->create(['name' => 'Maths', 'price_per_session' => 500, 'price' => 2000]);

    $teachers = collect();
    for ($t = 1; $t <= 8; $t++) {
        $teachers->push(Teacher::create([
            'name' => "Prof $t",
            'email' => "prof$t@perf.dz",
            'status' => 'active',
            'commission_percentage' => 40,
        ]));
    }

    $groups = collect();
    for ($g = 1; $g <= 12; $g++) {
        $grp = CourseClass::factory()->create([
            'name' => "G-$g",
            'course_id' => $course->id,
            'teacher_id' => $teachers[($g - 1) % 8]->id,
        ]);
        Schedule::create([
            'class_id' => $grp->id,
            'room_id' => $room->id,
            'day_of_week' => 'saturday',
            'start_time' => '09:00',
            'end_time' => '10:30',
        ]);
        $groups->push($grp);
    }

    $today = now()->toDateString();
    for ($s = 1; $s <= 20; $s++) {
        $st = Student::create([
            'name' => "Student $s",
            'email' => "student$s@perf.dz",
            'sessions_left' => 2,
            'status' => 'active',
        ]);
        $grp = $groups[($s - 1) % 12];
        $grp->students()->attach($st->id);
        AttendanceRecord::create(['class_id' => $grp->id, 'student_id' => $st->id, 'date' => $today, 'status' => 'present']);
        TuitionPayment::create([
            'student_id' => $st->id,
            'class_id' => $grp->id,
            'amount' => 1000,
            'sessions_purchased' => 2,
            'method' => 'cash',
            'paid_on' => $today,
            'recorded_by' => $admin->id,
        ]);
    }

    $countQueries = function (string $url) use ($admin): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($admin)->get($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    expect($countQueries(route('admin.attendance')))->toBeLessThan(25);
    expect($countQueries(route('admin.payments')))->toBeLessThan(30);
    expect($countQueries(route('admin.employee-payments.index')))->toBeLessThan(20);
    expect($countQueries(route('admin.students.index')))->toBeLessThan(20);
    expect($countQueries(route('admin.accounting.index')))->toBeLessThan(25);

    // Lazy movable-dates endpoint works on demand
    $movableRes = $this->actingAs($admin)->getJson(route('admin.attendance.movable-dates', [
        'class_id' => $groups->first()->id,
        'date' => $today,
    ]));
    $movableRes->assertOk()->assertJsonStructure(['class_id', 'movable_dates']);
});

test('11. payments DA-only inline form calculates sessions strictly from group price_per_session (250/500/1000), never grossDue, and stacks Avance badge', function () {
    /** @var TestCase $this */
    $admin = makeProdTestAdmin();

    $director = Teacher::create(['name' => 'كعواش حبيبة', 'email' => 'dir@habiba.dz', 'status' => 'active', 'commission_percentage' => 0]);
    $teacherStd = Teacher::create(['name' => 'Prof Reda', 'email' => 'reda@habiba.dz', 'status' => 'active', 'commission_percentage' => 40]);

    $course250 = Course::factory()->create(['name' => 'Arabe 250', 'price_per_session' => 250, 'price' => 1000]);
    $course500 = Course::factory()->create(['name' => 'Maths 500', 'price_per_session' => 500, 'price' => 2000]);
    $course1000 = Course::factory()->create(['name' => 'إنجليزية للكبار', 'price_per_session' => 1000, 'price' => 4000]);

    $group250 = CourseClass::factory()->create(['name' => 'ARB-1', 'course_id' => $course250->id, 'teacher_id' => $director->id]);
    $group500 = CourseClass::factory()->create(['name' => 'MAT-1', 'course_id' => $course500->id, 'teacher_id' => $teacherStd->id]);
    $group1000 = CourseClass::factory()->create(['name' => 'ENG-ADULT', 'course_id' => $course1000->id, 'teacher_id' => $teacherStd->id]);

    // Multi-group student with 3000 DA total due (6 attended sessions at 500 DA)
    $student = Student::create(['name' => 'Rayan Mansouri', 'email' => 'rayan@habiba.dz', 'sessions_left' => 0, 'status' => 'active']);
    $group500->students()->attach($student->id);
    $group250->students()->attach($student->id);
    $group1000->students()->attach($student->id);

    for ($d = 1; $d <= 6; $d++) {
        AttendanceRecord::create([
            'class_id' => $group500->id,
            'student_id' => $student->id,
            'date' => now()->subDays($d)->toDateString(),
            'status' => 'present',
        ]);
    }

    // Check /payments page: NO visible sessions spinner in inline form, NO data-unit-price leaking grossDue (3000)
    $pageBefore = $this->actingAs($admin)->get(route('admin.payments'));
    $pageBefore->assertOk();
    $htmlBefore = $pageBefore->getContent();
    expect($htmlBefore)->not->toContain('data-unit-price="3000"');
    // Inline table form must NOT contain sessions_purchased input (only edit modal has edit_pay_sessions)
    $tableSectionEnd = strpos($htmlBefore, 'Historique des Paiements Enregistrés');
    expect($tableSectionEnd)->not->toBeFalse();
    $inlineTableHtml = substr($htmlBefore, 0, $tableSectionEnd);
    expect($inlineTableHtml)->not->toContain('name="sessions_purchased"');

    // Case 1: 500 DA on 500 DA/session group (despite 3000 DA total due!) -> amount=500, sessions_purchased=1
    $res500 = $this->actingAs($admin)->postJson(route('admin.payments.store'), [
        'student_id' => $student->id,
        'class_id' => $group500->id,
        'amount' => 500,
    ]);
    $res500->assertCreated();
    $pay500 = TuitionPayment::findOrFail($res500->json('payment_id'));
    expect((int) $pay500->amount)->toBe(500);
    expect((int) $pay500->sessions_purchased)->toBe(1);
    expect((int) $student->fresh()->sessions_left)->toBe(1);

    // Thermal receipt displays exact 500 DA & +1 séance(s)
    $this->actingAs($admin)->get(route('admin.payments.ticket', ['payment' => $pay500->id, 'autoprint' => 0]))
        ->assertOk()
        ->assertSee('500 DA')
        ->assertSee('+1 séance(s)');

    // Case 2: 1000 DA on 250 DA/session group (كعواش حبيبة) -> amount=1000, sessions_purchased=4
    $res250 = $this->actingAs($admin)->postJson(route('admin.payments.store'), [
        'student_id' => $student->id,
        'class_id' => $group250->id,
        'amount' => 1000,
    ]);
    $res250->assertCreated();
    $pay250 = TuitionPayment::findOrFail($res250->json('payment_id'));
    expect((int) $pay250->amount)->toBe(1000);
    expect((int) $pay250->sessions_purchased)->toBe(4);
    expect((int) $student->fresh()->sessions_left)->toBe(5);

    // Case 3: 2000 DA on 1000 DA/session group (إنجليزية للكبار) -> amount=2000, sessions_purchased=2
    // Total paid = 500 + 1000 + 2000 = 3500 DA vs 3000 DA due -> 500 DA Avance!
    $res1000 = $this->actingAs($admin)->postJson(route('admin.payments.store'), [
        'student_id' => $student->id,
        'class_id' => $group1000->id,
        'amount' => 2000,
    ]);
    $res1000->assertCreated()
        ->assertJsonPath('student_row.advance_amount', 500);
    $pay1000 = TuitionPayment::findOrFail($res1000->json('payment_id'));
    expect((int) $pay1000->amount)->toBe(2000);
    expect((int) $pay1000->sessions_purchased)->toBe(2);
    expect((int) $student->fresh()->sessions_left)->toBe(7);

    // Thermal receipt displays exact 2,000 DA & +2 séance(s)
    $this->actingAs($admin)->get(route('admin.payments.ticket', ['payment' => $pay1000->id, 'autoprint' => 0]))
        ->assertOk()
        ->assertSee('2,000 DA')
        ->assertSee('+2 séance(s)');

    // Partial payment (300 DA on 500 DA/session) works cleanly without error -> amount=300, sessions_purchased=0
    $resPartial = $this->actingAs($admin)->postJson(route('admin.payments.store'), [
        'student_id' => $student->id,
        'class_id' => $group500->id,
        'amount' => 300,
    ]);
    $resPartial->assertCreated();
    $payPartial = TuitionPayment::findOrFail($resPartial->json('payment_id'));
    expect((int) $payPartial->amount)->toBe(300);
    expect((int) $payPartial->sessions_purchased)->toBe(0);

    // Page now shows purple Avance badge stacked ABOVE the amount (flex-col)
    $pageAfter = $this->actingAs($admin)->get(route('admin.payments'));
    $pageAfter->assertOk();
    $htmlAfter = $pageAfter->getContent();
    expect($htmlAfter)->toContain('flex-col items-start gap-0.5');
    $posAvance = strpos($htmlAfter, '>Avance</span>');
    $posPlus800 = strpos($htmlAfter, '+ 800 DA');
    expect($posAvance)->not->toBeFalse();
    expect($posPlus800)->not->toBeFalse();
    expect($posAvance)->toBeLessThan($posPlus800);
});
