<?php
// Seed only a disposable browser-test database inside an altiora-test-* temp directory.
$path = getenv('TEST_BROWSER_DATABASE');
$dir = $path ? realpath(dirname($path)) : false;
if (!$dir || !str_starts_with(basename($dir), 'altiora-test-') || basename($path) !== 'browser.sqlite') {
  fwrite(STDERR, "A disposable browser database path is required.\n"); exit(1);
}
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null, 'database.connections.sqlite.database' => $path]);
if (!file_exists($path)) touch($path);
$console->call('migrate', ['--force' => true]);
use App\Models\{School, User, Classroom, Course, ClassCourseAssignment, Student};
$school = School::create(['name' => 'Browser Academy', 'active' => true, 'brand_color' => '#047857', 'notify_channels' => 'email']);
foreach (['admin', 'teacher', 'accountant'] as $role) {
  $users[$role] = User::create(['school_id' => $school->id, 'role' => $role, 'name' => ucfirst($role),
    'email' => $role.'@browser.test', 'password' => 'browser-password']);
}
User::create(['role' => 'superadmin', 'name' => 'Platform', 'email' => 'super@browser.test', 'password' => 'browser-password']);
auth()->setUser($users['admin']);
$class = Classroom::create(['name' => 'Class A', 'teacher_id' => $users['teacher']->id]);
$course = Course::create(['name' => 'Math', 'active' => true]);
ClassCourseAssignment::create(['classroom_id' => $class->id, 'course_id' => $course->id, 'teacher_id' => $users['teacher']->id, 'active' => true]);
Student::create(['classroom_id' => $class->id, 'name' => 'Test Student', 'parent_email' => 'parent@example.test']);
Student::create(['classroom_id' => $class->id, 'name' => 'Second Student', 'parent_email' => 'parent2@example.test']);
echo "Browser fixture ready.\n";
