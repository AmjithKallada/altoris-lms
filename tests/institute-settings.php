<?php
// Run with php tests/institute-settings.php. Uses an isolated SQLite database.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
use App\Models\{School, User, Classroom};
use App\Support\SchoolPalette;
use Illuminate\Support\Facades\Auth;
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
function instituteHit($user, $path, $method = 'GET', $data = [], $status = 200) {
  global $http;
  Auth::setUser($user);
  $response = $http->handle(Illuminate\Http\Request::create($path, $method, $data, [], [], ['HTTP_ACCEPT' => 'application/json']));
  if ($response->getStatusCode() !== $status) throw new RuntimeException("$path returned ".$response->getStatusCode()." instead of $status");
  return $response;
}
$school = School::create(['name' => 'North', 'brand_color' => '#047857', 'upi_id' => 'north@bank']);
$other = School::create(['name' => 'South']);
$admin = User::create(['school_id' => $school->id, 'role' => 'admin', 'name' => 'Admin', 'email' => 'admin@north.test', 'password' => 'password123']);
$teacher = User::create(['school_id' => $school->id, 'role' => 'teacher', 'name' => 'Teacher', 'email' => 'teacher@north.test', 'password' => 'password123']);
$outsider = User::create(['school_id' => $other->id, 'role' => 'teacher', 'name' => 'Other', 'email' => 'other@south.test', 'password' => 'password123']);
$html = instituteHit($admin, '/settings')->getContent();
if (!str_contains($html, '--school-color:#047857') || !str_contains($html, '/settings/reset')) throw new RuntimeException('Brand or reset missing');
instituteHit($admin, '/settings', 'POST', ['name' => 'North', 'institution_type' => 'school', 'notify_target' => 'guardian',
  'grade_scale' => 'percent', 'brand_color' => '#0369a1', 'upi_id' => 'north@bank'], 302);
if ($school->fresh()->brand_color !== '#0369a1') throw new RuntimeException('Brand not saved');
instituteHit($admin, '/settings/reset', 'POST', [], 302);
if ($school->fresh()->brand_color !== SchoolPalette::DEFAULT || $school->fresh()->upi_id !== 'north@bank') throw new RuntimeException('Reset failed');
instituteHit($teacher, '/settings/reset', 'POST', [], 403);
$html = instituteHit($admin, '/teachers?role=teacher&q=Teacher')->getContent();
if (!str_contains($html, 'teacher@north.test') || str_contains($html, 'other@south.test')) throw new RuntimeException('Directory isolation failed');
instituteHit($admin, '/teachers/'.$outsider->id.'/edit', 'GET', [], 403);
instituteHit($admin, '/teachers/'.$outsider->id, 'POST', ['name' => 'Other', 'email' => 'other@south.test', 'role' => 'admin'], 403);
instituteHit($admin, '/teachers', 'POST', ['name' => 'Finance', 'email' => 'finance@north.test', 'role' => 'accountant',
  'password' => 'password123', 'password_confirmation' => 'password123'], 302);
instituteHit($admin, '/teachers/'.$teacher->id, 'POST', ['name' => 'Teacher', 'email' => 'teacher@north.test', 'role' => 'accountant'], 302);
if ($teacher->fresh()->role !== 'accountant') throw new RuntimeException('Role update failed');
instituteHit($admin, '/teachers/'.$admin->id, 'POST', ['name' => 'Admin', 'email' => 'admin@north.test', 'role' => 'teacher'], 403);
instituteHit($admin, '/teachers/'.$admin->id, 'DELETE', [], 403);
foreach (['#ffffff', '#000000', '#ffcc00', '#4f46e5', 'invalid'] as $color) {
  $palette = SchoolPalette::make($color);
  if (!preg_match('/^#[0-9a-f]{6}$/', $palette['color'])) throw new RuntimeException('Invalid palette');
}
echo "Institute settings, branding and staff access passed.\n";
