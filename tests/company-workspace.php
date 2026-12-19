<?php
// Run with php tests/company-workspace.php. Uses an isolated SQLite database.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
use App\Models\{CompanyPayment, CompanyTicket, School, User};
use App\Support\CompanyPermissions;
use Illuminate\Support\Facades\Auth;

$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
function hitCompany($actor, $path, $method = 'GET', $data = [], $expected = 200) {
  global $http;
  Auth::setUser($actor);
  $response = $http->handle(Illuminate\Http\Request::create($path, $method, $data, [], [], ['HTTP_ACCEPT' => 'application/json']));
  if ($response->getStatusCode() !== $expected) {
    throw new RuntimeException($path.' returned '.$response->getStatusCode().' expected '.$expected.' '.substr($response->getContent(), 0, 400));
  }
  return $response;
}
$super = User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123', 'role' => 'superadmin']);
hitCompany($super, '/company');
hitCompany($super, '/company/staff');
hitCompany($super, '/company/staff', 'POST', ['name' => 'Sales', 'email' => 'sales@example.com', 'password' => 'longpassword123',
  'password_confirmation' => 'longpassword123', 'department' => 'sales', 'permissions' => CompanyPermissions::PRESETS['sales'], 'enabled' => 1], 302);
$sales = User::where('email', 'sales@example.com')->firstOrFail();
Auth::logout();
$login = $http->handle(Illuminate\Http\Request::create('/login', 'POST', ['email' => 'sales@example.com', 'password' => 'longpassword123']));
if ($login->getStatusCode() !== 302 || !str_ends_with($login->headers->get('Location'), '/company')) {
  throw new RuntimeException('Employee login did not redirect to the workspace');
}
hitCompany($super, '/company/staff/'.$sales->id.'/edit');
hitCompany($sales, '/company');
hitCompany($sales, '/company/payments', 'GET', [], 403);
hitCompany($sales, '/company/staff', 'GET', [], 403);
hitCompany($sales, '/classes', 'GET', [], 403);
hitCompany($sales, '/company/institutions', 'POST', ['school' => 'Test College', 'type' => 'college',
  'name' => 'College Admin', 'email' => 'college@example.com', 'password' => 'password123'], 302);
$school = School::where('name', 'Test College')->firstOrFail();
hitCompany($sales, '/company/institutions');
hitCompany($sales, '/company/school-search?q=Test');
foreach (['finance', 'support', 'operations'] as $dept) {
  $users[$dept] = User::create(['name' => ucfirst($dept), 'email' => $dept.'@example.com', 'password' => 'password123',
    'role' => 'company_staff', 'company_department' => $dept, 'company_permissions' => CompanyPermissions::PRESETS[$dept], 'company_enabled' => true])->fresh();
}
$finance = $users['finance'];
hitCompany($finance, '/company/payments');
hitCompany($finance, '/company/payments', 'POST', ['school_id' => $school->id, 'amount' => '500.50',
  'paid_on' => today()->toDateString(), 'method' => 'bank', 'reference' => 'BANK-123'], 302);
$payment = CompanyPayment::firstOrFail();
hitCompany($finance, '/company/payments/'.$payment->id.'/void', 'POST', ['reason' => 'Duplicate entry'], 302);
if (!$payment->fresh()->voided_at) throw new RuntimeException('Payment was not voided');
$support = $users['support'];
hitCompany($support, '/company/support');
hitCompany($support, '/company/support', 'POST', ['school_id' => $school->id, 'type' => 'complaint',
  'subject' => 'Login issue', 'details' => 'Reported by the administrator'], 302);
$ticket = CompanyTicket::firstOrFail();
hitCompany($support, '/company/support/'.$ticket->id, 'POST', ['status' => 'resolved'], 302);
if ($ticket->fresh()->status !== 'resolved') throw new RuntimeException('Ticket status was not updated');
hitCompany($users['operations'], '/company/payments');
hitCompany($users['operations'], '/company/payments', 'POST', [], 403);
hitCompany($users['operations'], '/company/support', 'POST', [], 403);
$sales->update(['company_enabled' => false]);
hitCompany($sales->fresh(), '/company', 'GET', [], 403);
echo "Company workspace permissions and workflows passed.\n";
