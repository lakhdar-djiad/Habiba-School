<?php

use App\Http\Controllers\AdminClassroomController;
use App\Http\Controllers\AdminCourseController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminBackupController;
use App\Http\Controllers\AdminEmployeeController;
use App\Http\Controllers\AdminEmployeePaymentController;
use App\Http\Controllers\AdminScheduleController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AdminTimetableHubController;
use App\Http\Controllers\SecretaryOperationsController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\AdminExcursionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// 1. Root & Language Redirects
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('admin.attendance');
    }
    return redirect()->route('login');
})->name('home');

Route::get('/register-login', function () {
    return redirect()->route('login');
})->name('register-login');

Route::get('/set-locale/{locale}', function (string $locale) {
    if (in_array($locale, ['fr', 'ar'])) {
        session()->put('locale', $locale);
    }
    return redirect()->back();
})->name('set-locale');

// 2. Authenticated Admin Portal Routes
Route::middleware(['auth'])->group(function () {
    
    // Redirect dashboard to attendance
    Route::get('/dashboard', function () {
        return redirect()->route('admin.attendance');
    })->name('admin.dashboard');

    // Attendance (Présences, Tableau mensuel, Séances exceptionnelles & Feuille A4)
    Route::get('/attendance', [AdminAttendanceController::class, 'index'])->name('admin.attendance');
    Route::get('/attendance/data', [AdminAttendanceController::class, 'data'])->name('admin.attendance.data');
    Route::get('/attendance/movable-dates', [AdminAttendanceController::class, 'movableDates'])->name('admin.attendance.movable-dates');
    Route::post('/attendance', [AdminAttendanceController::class, 'store'])->name('admin.attendance.store');
    Route::post('/attendance/toggle', [AdminAttendanceController::class, 'toggleStudent'])->name('admin.attendance.toggle');
    Route::post('/attendance/exceptions/extra', [AdminAttendanceController::class, 'storeExtraSession'])->name('admin.attendance.exceptions.extra');
    Route::post('/attendance/exceptions/move', [AdminAttendanceController::class, 'moveSession'])->name('admin.attendance.exceptions.move');
    Route::post('/attendance/exceptions/cancel', [AdminAttendanceController::class, 'cancelSession'])->name('admin.attendance.exceptions.cancel');
    Route::delete('/attendance/exceptions/{exception}', [AdminAttendanceController::class, 'destroyException'])->whereNumber('exception')->name('admin.attendance.exceptions.destroy');
    Route::get('/attendance/print', [AdminAttendanceController::class, 'printSheet'])->name('admin.attendance.print');



    // Courses (Cours)
    Route::get('/courses', [AdminCourseController::class, 'index'])->name('admin.courses.index');
    Route::post('/courses', [AdminCourseController::class, 'store'])->name('admin.courses.store');
    Route::patch('/courses/{course}', [AdminCourseController::class, 'update'])->whereNumber('course')->name('admin.courses.update');
    Route::delete('/courses/{course}', [AdminCourseController::class, 'destroy'])->whereNumber('course')->name('admin.courses.destroy');

    // Classrooms (Salles de classe)
    Route::get('/classrooms', [AdminClassroomController::class, 'index'])->name('admin.classrooms.index');
    Route::post('/classrooms', [AdminClassroomController::class, 'store'])->name('admin.classrooms.store');
    Route::patch('/classrooms/{room}', [AdminClassroomController::class, 'update'])->whereNumber('room')->name('admin.classrooms.update');
    Route::delete('/classrooms/{room}', [AdminClassroomController::class, 'destroy'])->whereNumber('room')->name('admin.classrooms.destroy');

    // Schedules (Emplois du temps)
    Route::get('/schedule', [AdminScheduleController::class, 'index'])->name('admin.schedule.index');
    Route::get('/schedule/timetable-hub', [AdminTimetableHubController::class, 'index'])->name('admin.schedule.timetable-hub');
    Route::post('/schedule', [AdminScheduleController::class, 'store'])->name('admin.schedule.store');
    Route::patch('/schedule/{schedule}', [AdminScheduleController::class, 'update'])->whereNumber('schedule')->name('admin.schedule.update');
    Route::delete('/schedule/{schedule}', [AdminScheduleController::class, 'destroy'])->whereNumber('schedule')->name('admin.schedule.destroy');
    Route::get('/timetable', [TimetableController::class, 'index'])->name('timetable.index');

    // Student Tuition Payments (Paiements de scolarité)
    Route::get('/payments', [SecretaryOperationsController::class, 'payments'])->name('admin.payments');
    Route::post('/payments', [SecretaryOperationsController::class, 'storePayment'])->name('admin.payments.store');
    Route::patch('/payments/{payment}', [SecretaryOperationsController::class, 'updatePayment'])->whereNumber('payment')->name('admin.payments.update');
    Route::delete('/payments/{payment}', [SecretaryOperationsController::class, 'destroyPayment'])->whereNumber('payment')->name('admin.payments.destroy');
    Route::get('/payments/{payment}/ticket', [SecretaryOperationsController::class, 'paymentTicket'])->whereNumber('payment')->name('admin.payments.ticket');

    // Accounting / Comptabilité
    Route::get('/accounting', [\App\Http\Controllers\AccountingController::class, 'index'])->name('admin.accounting.index');

    // Student Accounts / Listing & Profile (Gestion des élèves)
    Route::get('/students', [SecretaryOperationsController::class, 'accounts'])->name('admin.students.index');
    Route::post('/students', [SecretaryOperationsController::class, 'storeAccount'])->name('admin.students.store');
    Route::get('/students/{student}', [SecretaryOperationsController::class, 'showAccount'])->whereNumber('student')->name('admin.students.show');
    Route::get('/students/{student}/print', [SecretaryOperationsController::class, 'printAccount'])->whereNumber('student')->name('admin.students.print');
    Route::patch('/students/{student}', [SecretaryOperationsController::class, 'updateAccount'])->whereNumber('student')->name('admin.students.update');
    Route::delete('/students/{student}', [SecretaryOperationsController::class, 'destroyAccount'])->whereNumber('student')->name('admin.students.destroy');

    // Teachers (Enseignants & Fiche A4)
    Route::get('/teachers', [AdminEmployeeController::class, 'index'])->name('admin.employees.index');
    Route::post('/teachers', [AdminEmployeeController::class, 'storeTeacher'])->name('admin.employees.teachers.store');
    Route::get('/teachers/{teacher}', [AdminEmployeeController::class, 'showTeacher'])->whereNumber('teacher')->name('admin.teachers.show');
    Route::get('/teachers/{teacher}/print', [AdminEmployeeController::class, 'printTeacher'])->whereNumber('teacher')->name('admin.teachers.print');
    Route::patch('/teachers/{teacher}', [AdminEmployeeController::class, 'updateTeacher'])->whereNumber('teacher')->name('admin.employees.teachers.update');
    Route::delete('/teachers/{teacher}', [AdminEmployeeController::class, 'destroyTeacher'])->whereNumber('teacher')->name('admin.employees.teachers.destroy');

    // Teacher / Employee Payments & Thermal Ticket
    Route::get('/employee-payments', [AdminEmployeePaymentController::class, 'index'])->name('admin.employee-payments.index');
    Route::get('/employee-payments/{employee}', [AdminEmployeePaymentController::class, 'show'])->whereNumber('employee')->name('admin.employee-payment.show');
    Route::get('/employee-payments/{employee}/pdf', [AdminEmployeePaymentController::class, 'receiptPdf'])->whereNumber('employee')->name('admin.employee-payment.receipt-pdf');
    Route::get('/employee-payments/ticket/{employeePayment}', [AdminEmployeePaymentController::class, 'paymentTicket'])->whereNumber('employeePayment')->name('admin.employee-payments.ticket');
    Route::patch('/employee-payments/{employee}', [AdminEmployeePaymentController::class, 'update'])->whereNumber('employee')->name('admin.employee-payments.update');
    Route::patch('/employee-payments/record/{employeePayment}', [AdminEmployeePaymentController::class, 'updateRecord'])->whereNumber('employeePayment')->name('admin.employee-payments.record.update');
    Route::delete('/employee-payments/record/{employeePayment}', [AdminEmployeePaymentController::class, 'destroyRecord'])->whereNumber('employeePayment')->name('admin.employee-payments.record.destroy');

    // Student Card & Scholarship Activations
    Route::post('/students/scholarships/activate', [SecretaryOperationsController::class, 'activateScholarship'])->name('admin.students.scholarships.activate');

    // Groups / Course Classes (Groupes de cours)
    Route::get('/groups', [SecretaryOperationsController::class, 'groups'])->name('admin.groups');
    Route::post('/groups', [SecretaryOperationsController::class, 'storeGroup'])->name('admin.groups.store');
    Route::patch('/groups/{group}', [SecretaryOperationsController::class, 'updateGroup'])->whereNumber('group')->name('admin.groups.update');
    Route::delete('/groups/{group}', [SecretaryOperationsController::class, 'destroyGroup'])->whereNumber('group')->name('admin.groups.destroy');
    Route::post('/groups/enroll', [SecretaryOperationsController::class, 'enrollStudent'])->name('admin.groups.enroll');
    Route::post('/groups/remove-student', [SecretaryOperationsController::class, 'removeStudentFromGroup'])->name('admin.groups.remove-student');
    Route::patch('/groups/{group}/students/{student}/status', [SecretaryOperationsController::class, 'updateEnrollmentStatus'])
        ->whereNumber(['group', 'student'])
        ->name('admin.groups.students.status');
    
    Route::get('/groups/students/search', [SecretaryOperationsController::class, 'searchStudents'])->name('admin.groups.students.search');
    Route::get('/groups/teachers/search', [SecretaryOperationsController::class, 'searchTeachers'])->name('admin.groups.teachers.search');

    // Excursions
    Route::get('/excursions', [AdminExcursionController::class, 'index'])->name('admin.excursions.index');
    Route::post('/excursions', [AdminExcursionController::class, 'store'])->name('admin.excursions.store');
    Route::get('/excursions/{excursion}', [AdminExcursionController::class, 'show'])->whereNumber('excursion')->name('admin.excursions.show');
    Route::patch('/excursions/{excursion}', [AdminExcursionController::class, 'update'])->whereNumber('excursion')->name('admin.excursions.update');
    Route::delete('/excursions/{excursion}', [AdminExcursionController::class, 'destroy'])->whereNumber('excursion')->name('admin.excursions.destroy');
    Route::patch('/excursions/{excursion}/expenses', [AdminExcursionController::class, 'updateExpenses'])->whereNumber('excursion')->name('admin.excursions.expenses');
    Route::post('/excursions/{excursion}/participants', [AdminExcursionController::class, 'addParticipant'])->whereNumber('excursion')->name('admin.excursions.participants.add');
    Route::patch('/excursion-participants/{participant}', [AdminExcursionController::class, 'updateParticipant'])->whereNumber('participant')->name('admin.excursions.participants.update');
    Route::post('/excursion-participants/{participant}/pay', [AdminExcursionController::class, 'togglePayment'])->whereNumber('participant')->name('admin.excursions.participants.pay');
    Route::delete('/excursion-participants/{participant}', [AdminExcursionController::class, 'removeParticipant'])->whereNumber('participant')->name('admin.excursions.participants.destroy');
    Route::get('/excursion-participants/{participant}/ticket', [AdminExcursionController::class, 'ticket'])->whereNumber('participant')->name('admin.excursions.ticket');

    // Settings
    Route::get('/settings', [AdminSettingsController::class, 'edit'])->name('admin.settings');
    Route::patch('/settings', [AdminSettingsController::class, 'update'])->name('admin.settings.update');

    // Sauvegarde Excel (CSV UTF-8) – backups/excel/AAAA-MM/
    Route::post('/backups/excel', [AdminBackupController::class, 'exportExcel'])->name('admin.backups.excel');
    Route::get('/backups/excel/{month}/{file}', [AdminBackupController::class, 'download'])
        ->where(['month' => '\d{4}-\d{2}', 'file' => '[A-Za-z0-9_\-]+\.csv'])
        ->name('admin.backups.excel.download');
});

// Load settings endpoints
require __DIR__.'/settings.php';
