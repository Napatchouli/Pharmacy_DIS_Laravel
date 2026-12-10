<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$redactionSource = (string) env('DIS_REDACTION_SOURCE', '');
$backupAt = (string) env('DIS_BACKUP_AT', '02:00');

Schedule::command('dis:redactions:export', [$redactionSource])
    ->dailyAt($backupAt)
    ->withoutOverlapping();

Schedule::command('dis:backup', ['--redaction-source' => $redactionSource])
    ->dailyAt($backupAt)
    ->withoutOverlapping();
