<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * กำหนดเวลาส่ง MOPH Notify รายงานข้อมูลการตรวจ Blood Alcohol
 * ส่งทุกวันเวลา 07:30, 15:30 และ 23:30 น. (Asia/Bangkok)
 */
Schedule::command('blood-alc:notify-moph')
    ->dailyAt('07:30')
    ->timezone('Asia/Bangkok')
    ->withoutOverlapping(10);

Schedule::command('blood-alc:notify-moph')
    ->dailyAt('15:30')
    ->timezone('Asia/Bangkok')
    ->withoutOverlapping(10);

Schedule::command('blood-alc:notify-moph')
    ->dailyAt('23:30')
    ->timezone('Asia/Bangkok')
    ->withoutOverlapping(10);
