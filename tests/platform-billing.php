<?php
// Run with php tests/platform-billing.php. Uses an isolated SQLite database.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
use App\Models\{CompanyInvoice, CompanyPayment, CompanyTicket, School, User};
use App\Services\{PlatformBilling, PlatformInsights};
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;
Carbon::setTestNow('2026-12-19 12:00:00');
function checkBilling($condition, $message) { if (!$condition) throw new RuntimeException($message); }
function invalidAllocation($callback) {
  try { $callback(); } catch (ValidationException $e) { return; }
  throw new RuntimeException('Invalid allocation accepted');
}
$admin = User::create(['role' => 'superadmin', 'name' => 'Admin', 'email' => 'billing@example.com', 'password' => 'password123']);
Auth::setUser($admin);
$school = School::create(['name' => 'Active', 'active' => true, 'custom_price' => 1000]);
$expired = School::create(['name' => 'Expired', 'active' => true, 'custom_price' => 500, 'expires_on' => today()->subDay()]);
$other = School::create(['name' => 'Other', 'active' => false, 'custom_price' => 200]);
$billing = new PlatformBilling;
checkBilling($billing->generate() === 1 && $billing->generate() === 0, 'Generation must be idempotent and exclude expired schools');
$invoice = CompanyInvoice::withPayments()->firstOrFail();
checkBilling($invoice->school_id === $school->id && $invoice->balance === 1000.0, 'Incorrect invoice');
$payment = CompanyPayment::create(['school_id' => $school->id, 'amount' => 600, 'paid_on' => today(), 'method' => 'bank']);
$wrong = CompanyPayment::create(['school_id' => $other->id, 'amount' => 100, 'paid_on' => today(), 'method' => 'cash']);
invalidAllocation(fn () => $billing->allocate($invoice, $wrong, 100));
invalidAllocation(fn () => $billing->allocate($invoice, $payment, 601));
$billing->allocate($invoice, $payment, 400);
checkBilling($invoice->fresh()->withPayments()->firstWhere('id', $invoice->id)->balance === 600.0, 'Partial balance incorrect');
$invoice->update(['due_on' => today()->subDay()]);
$summary = $billing->summary();
checkBilling($summary['overdue'] === 1 && $summary['overdueAmount'] === 600.0, 'Overdue summary incorrect');
$billing->allocate($invoice, $payment, 200);
invalidAllocation(fn () => $billing->allocate($invoice, $payment, 1));
$payment->update(['voided_at' => now()]);
checkBilling($billing->summary()['overdueAmount'] === 1000.0, 'Voided payment must restore balance');
$replacement = CompanyPayment::create(['school_id' => $school->id, 'amount' => 1000, 'paid_on' => today(), 'method' => 'bank']);
$billing->allocate($invoice, $replacement, 1000);
checkBilling($billing->summary()['open'] === 0, 'Paid invoice still open');
$ticket = CompanyTicket::create(['school_id' => $school->id, 'type' => 'complaint', 'status' => 'open',
  'subject' => 'Issue', 'details' => 'Details', 'first_response_at' => now()->addMinutes(10)]);
$insights = (new PlatformInsights)->overview();
checkBilling($insights['openComplaints'] === 1 && $insights['responseMinutes'] === 10.0, 'Support metrics incorrect');
checkBilling((float) $insights['revenue']->sum('total') === 1000.0, 'Revenue allocation incorrect');
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
foreach (['/super', '/company/invoices?status=paid', '/company/invoices/'.$invoice->id,
  '/company/support?type=complaint&status=unresolved'] as $path) {
  $response = $http->handle(Illuminate\Http\Request::create($path));
  checkBilling($response->getStatusCode() === 200, "$path returned ".$response->getStatusCode());
}
Carbon::setTestNow();
echo "Platform billing and insights passed.\n";
