<?php
// Run with php tests/website-leads.php. Uses isolated in-memory SQLite.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
    'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);

use App\Models\{SalesLead, User, WebsiteContent};
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
function websiteHit($http, $path, $method = 'GET', $data = []) {
    $response = $http->handle(Request::create($path, $method, $data));
    if ($response->getStatusCode() >= 400) throw new RuntimeException($path.' returned '.$response->getStatusCode());
    return $response;
}
websiteHit($http, '/about');
websiteHit($http, '/contact');
websiteHit($http, '/contact', 'POST', ['name' => 'Test Contact', 'email' => 'contact@example.test',
    'institution' => 'Test Academy', 'message' => 'Please arrange a demo.']);
$lead = SalesLead::firstOrFail();
$sales = User::create(['name' => 'Sales Agent', 'email' => 'sales@example.test', 'password' => 'test-password',
    'role' => 'company_staff', 'company_department' => 'sales', 'company_enabled' => true,
    'company_permissions' => ['institutions.view', 'institutions.create']]);
Auth::setUser($sales);
websiteHit($http, '/company/leads');
websiteHit($http, '/company/leads/'.$lead->id.'/convert', 'POST', ['school' => 'Test Academy',
    'type' => 'school', 'name' => 'Test Contact', 'email' => 'contact@example.test',
    'password' => 'test-password-123', 'password_confirmation' => 'test-password-123']);
if ($lead->fresh()->converted_by != $sales->id || !$lead->fresh()->school_id) throw new RuntimeException('Conversion was not recorded');
$super = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test-password', 'role' => 'superadmin']);
Auth::setUser($super);
websiteHit($http, '/super/website');
$content = WebsiteContent::current();
$content['about_title'] = 'Our institution platform';
$content['team'] = [['name' => 'Team Member', 'role' => 'Director', 'bio' => 'Test bio']];
websiteHit($http, '/super/website', 'POST', $content);
if (WebsiteContent::current()['team'][0]['name'] !== 'Team Member') throw new RuntimeException('Website content was not saved');
echo "Website content and lead conversion passed.\n";
