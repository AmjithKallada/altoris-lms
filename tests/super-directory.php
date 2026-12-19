<?php
// Isolated scale and billing regression check. Run with php tests/super-directory.php.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$kernel->call('migrate', ['--force' => true]);
use App\Models\{Package, School, User};
use Illuminate\Support\Facades\{Auth, DB};
use App\Http\Controllers\SuperController;

function checkDirectory($condition, $message) {
  if (!$condition) throw new RuntimeException($message);
}
$super = User::create(['role' => 'superadmin', 'name' => 'Platform', 'email' => 'platform@example.com', 'password' => 'password123']);
Auth::setUser($super);
$package = Package::where('pricing', 'per_student')->firstOrFail();
$now = now();
for ($start = 0; $start < 10025; $start += 500) {
  $rows = [];
  for ($i = $start; $i < min($start + 500, 10025); $i++) {
    $rows[] = ['name' => 'Institute '.str_pad((string) $i, 5, '0', STR_PAD_LEFT),
      'package_id' => $package->id, 'active' => true, 'created_at' => $now, 'updated_at' => $now];
  }
  DB::table('schools')->insert($rows);
}
$first = School::orderBy('id')->first();
$first->update(['custom_price' => 1200]);
DB::table('students')->insert(['school_id' => $first->id, 'classroom_id' => 1, 'name' => 'Student', 'created_at' => $now, 'updated_at' => $now]);
$controller = new SuperController;
$dashboard = $controller->index()->getData();
checkDirectory($dashboard['total'] === 10025 && $dashboard['studentTotal'] === 1, 'Incorrect dashboard totals');
checkDirectory(abs($dashboard['mrr'] - (1200 + 10024 * (float) $package->min_price)) < 0.01, 'Incorrect revenue');
checkDirectory($dashboard['recent']->count() === 8, 'Recent list is unbounded');
$page = $controller->schools(Illuminate\Http\Request::create('/super/schools', 'GET', ['page' => 401]))->getData()['schools'];
checkDirectory($page->total() === 10025 && $page->count() === 25, 'Incorrect pagination');
$filtered = $controller->schools(Illuminate\Http\Request::create('/super/schools', 'GET', ['q' => 'Institute 00000']))->getData()['schools'];
checkDirectory($filtered->total() === 1 && $filtered->first()->student_count === 1, 'Search or student count failed');
$first->update(['active' => false]);
$suspended = $controller->schools(Illuminate\Http\Request::create('/super/schools', 'GET', ['status' => 'suspended']))->getData()['schools'];
checkDirectory($suspended->total() === 1, 'Status filter failed');
echo "Superadmin directory passed with 10,025 schools.\n";
