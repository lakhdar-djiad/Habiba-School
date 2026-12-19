<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Sauvegarde Excel mensuelle (également doublée par le déclencheur automatique hors-ligne TriggerMonthlyAutoBackup)
Schedule::command('school:export-excel')->monthlyOn(1, '08:00');

