<?php
// Isolated platform-wide chart data and rendering check.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
use App\Models\{CompanyPayment, CompanyTicket, School, Student, User};
use App\Services\PlatformAnalytics;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
Carbon::setTestNow('2026-12-31 12:00:00');
function verifyPlatform($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$super = User::create(['role' => 'superadmin', 'name' => 'Platform', 'email' => 'platform@example.com', 'password' => 'password123']);
Auth::setUser($super);
$a = School::create(['name' => 'School A', 'institution_type' => 'school', 'active' => true]);
$b = School::create(['name' => 'College B', 'institution_type' => 'college', 'active' => true]);
Student::withoutGlobalScope('school')->create(['school_id' => $a->id, 'classroom_id' => 1, 'name' => 'One']);
Student::withoutGlobalScope('school')->create(['school_id' => $b->id, 'classroom_id' => 2, 'name' => 'Two']);
CompanyPayment::create(['school_id' => $a->id, 'amount' => 500, 'paid_on' => '2026-12-31', 'method' => 'bank']);
CompanyPayment::create(['school_id' => $b->id, 'amount' => 900, 'paid_on' => '2026-12-31', 'method' => 'cash', 'voided_at' => now()]);
CompanyTicket::create(['school_id' => $b->id, 'type' => 'complaint', 'status' => 'open', 'subject' => 'Issue', 'details' => 'Details']);
CompanyTicket::create(['school_id' => $a->id, 'type' => 'praise', 'status' => 'open', 'subject' => 'Thanks', 'details' => 'Details']);
$data = (new PlatformAnalytics)->overview(6);
$last = $data['trend']->last();
verifyPlatform($last['schools'] === 2 && $last['students'] === 2 && $last['payments'] === 500.0, 'Platform totals incorrect');
verifyPlatform($last['complaints'] === 1 && $last['praises'] === 1 && $data['types']->sum() == 2, 'Feedback or institution mix incorrect');
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $http->handle(Illuminate\Http\Request::create('/super?months=12'));
verifyPlatform($response->getStatusCode() === 200 && str_contains($response->getContent(), 'platform-analytics.css')
  && str_contains($response->getContent(), 'Subscription payments'), 'Platform dashboard did not render');
Carbon::setTestNow();
echo "Platform analytics and rendering passed.\n";
