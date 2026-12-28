<?php

use App\Services\BookingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:sync', function (BookingService $bookings) {
    $this->info($bookings->syncDue().' booking diperbarui.');
})->purpose('Tutup booking yang lewat batas bayar dan selesaikan perjalanan yang sudah lewat');

Schedule::command('bookings:sync')->everyMinute()->withoutOverlapping();
