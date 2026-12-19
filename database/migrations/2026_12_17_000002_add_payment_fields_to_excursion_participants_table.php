<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('excursion_participants', function (Blueprint $table) {
            $table->integer('custom_price')->nullable()->after('phone');
            $table->integer('discount')->default(0)->after('custom_price');
            $table->integer('amount_paid')->nullable()->after('is_paid');
            $table->string('notes', 255)->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('excursion_participants', function (Blueprint $table) {
            $table->dropColumn(['custom_price', 'discount', 'amount_paid', 'notes']);
        });
    }
};
