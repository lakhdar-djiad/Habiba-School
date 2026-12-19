<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('excursions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('destination');
            $table->date('date');
            $table->text('details')->nullable();
            $table->integer('price')->default(0);
            $table->integer('bus_expense')->default(0);
            $table->integer('insurance_expense')->default(0);
            $table->integer('other_expenses')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('excursions');
    }
};
