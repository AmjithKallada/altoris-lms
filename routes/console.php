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

Artisan::command('platform:apply-upgrades', function (\App\Services\PackageUpgrade $upgrades) {
    $upgrades->applyDue();
    $this->info('Due package upgrades processed.');
})->purpose('Apply approved upgrades on their next payment date');

Schedule::command('platform:apply-upgrades')->daily()->withoutOverlapping();

if (config('platform.billing_automation')) {
    Schedule::command('platform:bill')->daily()->withoutOverlapping();
}
