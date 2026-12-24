<?php

use App\Models\ManagementSetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// O servidor tem de executar schedule:run a cada minuto; a regra só prepara rascunhos à hora configurada.
Schedule::command('billing:prepare')->everyMinute()->withoutOverlapping()
    ->when(function (): bool {
        $setting = ManagementSetting::find(1);

        return $setting?->schedule_enabled && now()->format('H:i') === $setting->schedule_time;
    });
