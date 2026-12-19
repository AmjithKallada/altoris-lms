<?php
// Run with php tests/dashboard-analytics.php. Uses an isolated SQLite database.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
$previousHandler = set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
use App\Models\{Assessment, Attendance, Classroom, Fee, Payment, Score, School, Student, User};
use App\Services\DashboardAnalytics;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
Carbon::setTestNow('2026-12-31 12:00:00');
function verifyAnalytics($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$school = School::create(['name' => 'First', 'active' => true]);
$admin = User::create(['school_id' => $school->id, 'role' => 'admin', 'name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123']);
Auth::setUser($admin);
$class = Classroom::create(['name' => 'Class A']);
$student = Student::create(['classroom_id' => $class->id, 'name' => 'Student']);
$fee = Fee::create(['classroom_id' => $class->id, 'student_id' => $student->id, 'title' => 'Tuition', 'amount' => 100, 'due_date' => '2026-12-30']);
Payment::create(['fee_id' => $fee->id, 'student_id' => $student->id, 'amount' => 40, 'method' => 'bank', 'paid_on' => '2026-12-31']);
Attendance::create(['classroom_id' => $class->id, 'student_id' => $student->id, 'date' => '2026-12-31', 'status' => 'present']);
$assessment = Assessment::create(['classroom_id' => $class->id, 'title' => 'Quiz', 'type' => 'test', 'max_marks' => 20, 'date' => '2026-12-31']);
Score::create(['assessment_id' => $assessment->id, 'student_id' => $student->id, 'marks' => 15]);
$service = new DashboardAnalytics;
$finance = $service->financeTotals();
verifyAnalytics($finance['billed'] === 100.0 && $finance['collected'] === 40.0 && $finance['out'] === 60.0 && $finance['overdue'] === 1, 'Finance totals incorrect');
$data = $service->overview(Classroom::withCount('students')->get(), 6);
$last = $data['trend']->last();
verifyAnalytics($last['billed'] === 100.0 && $last['received'] === 40.0 && $last['average'] === 75.0, 'Monthly trend incorrect');
verifyAnalytics($data['attendance']->last()['total'] == 1 && $data['methods']['bank'] == 40, 'Daily attendance or methods incorrect');
verifyAnalytics($data['classRows']->first()['attendance'] === 100.0 || $data['classRows']->first()['attendance'] === 100, 'Class attendance incorrect');
verifyAnalytics($data['classRows']->first()['balance'] === 60.0, 'Class balance incorrect: '.json_encode($data['classRows']));
verifyAnalytics($data['classRows']->first()['average'] == 75, 'Class score incorrect');
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $http->handle(Illuminate\Http\Request::create('/dashboard?months=12'));
verifyAnalytics($response->getStatusCode() === 200 && str_contains($response->getContent(), 'dashboard-analytics.css'), 'Dashboard did not render');
Carbon::setTestNow();
echo "Dashboard analytics totals, charts and rendering passed.\n";
