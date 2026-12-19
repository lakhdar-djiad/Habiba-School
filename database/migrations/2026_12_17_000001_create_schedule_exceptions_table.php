<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 20); // extra, cancelled, moved_out, moved_in
            $table->foreignId('linked_exception_id')
                ->nullable()
                ->constrained('schedule_exceptions')
                ->nullOnDelete();
            $table->date('original_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['class_id', 'date', 'type'], 'schedule_exceptions_class_date_type_unique');
            $table->index(['date', 'type'], 'schedule_exceptions_date_type_index');
            $table->index(['class_id', 'date'], 'schedule_exceptions_class_date_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedule_exceptions');
    }
};
