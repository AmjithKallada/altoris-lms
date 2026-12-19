<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('platform:bill', function (\App\Services\PlatformBilling $billing) {
    $this->info('Generated '.$billing->generate().' current-period invoices.');
})->purpose('Generate current platform subscription invoices');

if (config('platform.billing_automation')) {
    Schedule::command('platform:bill')->daily()->withoutOverlapping();
}
