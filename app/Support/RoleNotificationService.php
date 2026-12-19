<?php

namespace App\Support;

use App\Models\CourseClass;
use App\Models\Schedule;
use App\Models\TeacherResource;
use App\Models\TuitionPayment;
use App\Models\User;

class RoleNotificationService
{
    public function notifyEmployeePaymentChanged(User $employee, ?int $previousAmountPaid, array $paymentData): void
    {
        // No-op for local-only admin
    }

    public function notifyTeacherAssignedToGroup(CourseClass $group, ?int $previousTeacherId, User $issuer): void
    {
        // No-op for local-only admin
    }

    public function notifyStudentGroupEnrollmentChanged(CourseClass $group, $student, User $actor, string $action): void
    {
        // No-op for local-only admin
    }

    public function notifyTuitionPaymentRecorded(TuitionPayment $payment, User $actor): void
    {
        // No-op for local-only admin
    }

    public function notifyScheduleChanged(Schedule $schedule, User $actor, string $action): void
    {
        // No-op for local-only admin
    }

    public function notifyClassResourceUploaded(TeacherResource $resource): void
    {
        // No-op for local-only admin
    }
}
