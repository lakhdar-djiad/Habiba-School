<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajoute le statut d'inscription par groupe (actif / arrêté) sans aucune perte de données.
     */
    public function up(): void
    {
        Schema::table('class_student', function (Blueprint $table): void {
            if (! Schema::hasColumn('class_student', 'status')) {
                $table->string('status', 20)->default('active')->after('enrolled_at');
                $table->index(['class_id', 'status'], 'class_student_class_status_idx');
            }

            if (! Schema::hasColumn('class_student', 'stopped_at')) {
                $table->timestamp('stopped_at')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('class_student', function (Blueprint $table): void {
            if (Schema::hasColumn('class_student', 'stopped_at')) {
                $table->dropColumn('stopped_at');
            }

            if (Schema::hasColumn('class_student', 'status')) {
                $table->dropIndex('class_student_class_status_idx');
                $table->dropColumn('status');
            }
        });
    }
};
