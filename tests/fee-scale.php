<?php
// Run with php tests/fee-scale.php. Exercises the fee directory with 10,000 students in memory.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
use App\Models\{School, User, Classroom};
use Illuminate\Support\Facades\{Auth, DB};
$school = School::create(['name' => 'Scale Academy', 'active' => true]);
$user = User::create(['school_id' => $school->id, 'role' => 'admin', 'name' => 'Admin', 'email' => 'scale@example.test', 'password' => 'password123']);
Auth::setUser($user);
$class = Classroom::create(['name' => 'Class A']);
for ($start = 1; $start <= 10000; $start += 250) {
  $students = []; $fees = [];
  for ($i = $start; $i < min($start + 250, 10001); $i++) {
    $students[] = ['id' => $i, 'school_id' => $school->id, 'classroom_id' => $class->id, 'name' => 'Student '.$i];
    $fees[] = ['school_id' => $school->id, 'classroom_id' => $class->id, 'student_id' => $i,
      'title' => 'Tuition', 'amount' => 1000, 'due_date' => today()->toDateString()];
  }
  DB::table('students')->insert($students); DB::table('fees')->insert($fees);
}
$start = microtime(true);
$response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle(Illuminate\Http\Request::create('/fees'));
printf("Fee directory: HTTP %d, %.2fs, peak %.1f MB, HTML %.1f MB\n", $response->getStatusCode(),
  microtime(true) - $start, memory_get_peak_usage(true) / 1048576, strlen($response->getContent()) / 1048576);
if ($response->getStatusCode() !== 200) exit(1);
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$get = fn($url) => $http->handle(Illuminate\Http\Request::create($url));
$check = function ($condition, $message) { if (!$condition) { fwrite(STDERR, "Failed: $message\n"); exit(1); } };
$first = DB::table('fees')->where('student_id', 1)->value('id');
$second = DB::table('fees')->where('student_id', 2)->value('id');
DB::table('payments')->insert([
  ['school_id' => $school->id, 'fee_id' => $first, 'student_id' => 1, 'amount' => 1000, 'paid_on' => today()->toDateString()],
  ['school_id' => $school->id, 'fee_id' => $second, 'student_id' => 2, 'amount' => 200, 'paid_on' => today()->toDateString()],
]);
foreach (['paid' => 'Student 1', 'partial' => 'Student 2', 'pending' => 'Student 3'] as $status => $name) {
  $r = $get('/fees?status='.$status.'&q='.urlencode($name));
  $check($r->getStatusCode() === 200 && str_contains($r->getContent(), $name), "$status filter");
}
for ($i = 0; $i < 60; $i++) {
  DB::table('students')->insert(['school_id' => $school->id, 'classroom_id' => $class->id, 'name' => 'Unbilled '.$i]);
}
$r = $get('/fees?unbilled_page=2');
$check($r->getStatusCode() === 200 && str_contains($r->getContent(), 'Unbilled 59'), 'unbilled pagination');
$r = $get('/fees/students?classroom_id='.$class->id.'&q=Unbilled%2059');
$check($r->getStatusCode() === 200 && count(json_decode($r->getContent(), true)) === 1, 'student search');
echo "Fee filters, unbilled pagination and student search passed.\n";
