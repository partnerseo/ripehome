<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Instagram token'ı 60 günde bir sona erer; haftada bir yenile.
// Sunucuda cron gerekir: * * * * * cd /path/backend && php artisan schedule:run >> /dev/null 2>&1
\Illuminate\Support\Facades\Schedule::command('instagram:refresh-token')->weekly()->mondays()->at('04:17');
