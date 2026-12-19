<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Migration additive uniquement :
     * 1) Rend les champs horaires de `schedules` optionnels (nullables) pour permettre
     *    les créneaux partiels sans blocage.
     * 2) Ajoute les index SQL manquants sur les tables volumineuses (présences, paiements,
     *    inscriptions, horaires, paiements profs) sans toucher à aucune donnée existante.
     */
    public function up(): void
    {
        if (Schema::hasTable('schedules')) {
            Schema::table('schedules', function (Blueprint $table): void {
                $table->string('day_of_week')->nullable()->change();
                $table->time('start_time')->nullable()->change();
                $table->time('end_time')->nullable()->change();
            });

            if (! Schema::hasIndex('schedules', 'schedules_day_start_idx')) {
                Schema::table('schedules', function (Blueprint $table): void {
                    $table->index(['day_of_week', 'start_time'], 'schedules_day_start_idx');
                });
            }
        }

        if (Schema::hasTable('attendance_records')) {
            if (! Schema::hasIndex('attendance_records', 'att_student_status_date_idx')) {
                Schema::table('attendance_records', function (Blueprint $table): void {
                    $table->index(['student_id', 'status', 'date'], 'att_student_status_date_idx');
                });
            }

            if (! Schema::hasIndex('attendance_records', 'att_status_date_idx')) {
                Schema::table('attendance_records', function (Blueprint $table): void {
                    $table->index(['status', 'date'], 'att_status_date_idx');
                });
            }
        }

        if (Schema::hasTable('tuition_payments')) {
            if (! Schema::hasIndex('tuition_payments', 'tuition_class_student_idx')) {
                Schema::table('tuition_payments', function (Blueprint $table): void {
                    $table->index(['class_id', 'student_id'], 'tuition_class_student_idx');
                });
            }

            if (! Schema::hasIndex('tuition_payments', 'tuition_paid_on_idx')) {
                Schema::table('tuition_payments', function (Blueprint $table): void {
                    $table->index('paid_on', 'tuition_paid_on_idx');
                });
            }
        }

        if (Schema::hasTable('class_student')) {
            if (! Schema::hasIndex('class_student', 'class_student_student_status_idx')) {
                Schema::table('class_student', function (Blueprint $table): void {
                    $table->index(['student_id', 'status'], 'class_student_student_status_idx');
                });
            }
        }

        if (Schema::hasTable('employee_payments')) {
            if (! Schema::hasIndex('employee_payments', 'emp_pay_teacher_date_idx')) {
                Schema::table('employee_payments', function (Blueprint $table): void {
                    $table->index(['employee_id', 'created_at'], 'emp_pay_teacher_date_idx');
                });
            }

            if (! Schema::hasIndex('employee_payments', 'emp_pay_created_idx')) {
                Schema::table('employee_payments', function (Blueprint $table): void {
                    $table->index('created_at', 'emp_pay_created_idx');
                });
            }
        }
    }

    public function down(): void
    {
        $dropMap = [
            'schedules' => ['schedules_day_start_idx'],
            'attendance_records' => ['att_student_status_date_idx', 'att_status_date_idx'],
            'tuition_payments' => ['tuition_class_student_idx', 'tuition_paid_on_idx'],
            'class_student' => ['class_student_student_status_idx'],
            'employee_payments' => ['emp_pay_teacher_date_idx', 'emp_pay_created_idx'],
        ];

        foreach ($dropMap as $tableName => $indexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            foreach ($indexes as $indexName) {
                if (Schema::hasIndex($tableName, $indexName)) {
                    Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                        $table->dropIndex($indexName);
                    });
                }
            }
        }
    }
};
