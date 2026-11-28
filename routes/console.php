<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Recria os dados da demonstração uma vez por dia (só com APP_DEMO=true).
Schedule::command('demo:reset')->daily()->when(fn () => config('app.demo'));
