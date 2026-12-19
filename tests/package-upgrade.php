<?php
// Run with php tests/package-upgrade.php. Uses an isolated in-memory database.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
    'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);

use App\Models\{CompanyTicket, Package, School};
use App\Services\PackageUpgrade;
use Illuminate\Support\Carbon;

function checkUpgrade(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

Carbon::setTestNow('2026-12-19 12:00:00');
$old = Package::where('name', 'Standard')->firstOrFail();
$new = Package::where('name', 'Unlimited')->firstOrFail();
$school = School::create(['name' => 'Test school', 'package_id' => $old->id, 'expires_on' => '2027-01-31']);
$ticket = CompanyTicket::create(['school_id' => $school->id, 'requested_package_id' => $new->id,
    'type' => 'service_enquiry', 'status' => 'open', 'subject' => 'Package change request: Unlimited', 'details' => 'Test']);
$service = app(PackageUpgrade::class);
$service->approve($ticket, $new);
$service->applyDue();
checkUpgrade($school->fresh()->package_id == $old->id, 'Upgrade applied before payment date');
checkUpgrade($ticket->fresh()->upgrade_effective_on->toDateString() === '2027-01-31', 'Incorrect payment date');
Carbon::setTestNow('2027-01-31 12:00:00');
$service->applyDue();
$service->applyDue();
checkUpgrade($school->fresh()->package_id == $new->id, 'Package was not applied');
checkUpgrade($school->fresh()->expires_on->toDateString() === '2028-01-31', 'Incorrect yearly expiry');
checkUpgrade($ticket->fresh()->status === 'resolved', 'Request was not resolved');
Carbon::setTestNow();
echo "Package upgrade scheduling passed.\n";
