<?php

use App\Models\Adoption;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('adoptions:expire-reservations', function () {
    $count = Adoption::expireReservations();
    $this->info("{$count} reserva(s) expirada(s).");
})->purpose('Cancela reservas de adoção que ultrapassaram o prazo de 7 dias');

Schedule::command('adoptions:expire-reservations')->everyMinute()->withoutOverlapping();
