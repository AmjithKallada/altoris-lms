<?php
// Isolated integration check for assignments, permissions and weekly deadlines.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
use App\Models\{ClassCourseAssignment, Classroom, Course, School, User, WeeklyTimetable};
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
Carbon::setTestNow('2026-12-16 12:00:00');
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
function academicHit($user, $path, $method = 'GET', $data = [], $status = 200) {
  global $http;
  Auth::setUser($user);
  $response = $http->handle(Illuminate\Http\Request::create($path, $method, $data, [], [], ['HTTP_ACCEPT' => 'application/json']));
  if ($response->getStatusCode() !== $status) throw new RuntimeException($path.' returned '.$response->getStatusCode().' '.substr($response->getContent(), 0, 350));
  return $response;
}
$school = School::create(['name' => 'Academy', 'active' => true]);
$admin = User::create(['school_id' => $school->id, 'role' => 'admin', 'name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'password123']);
$teacher = User::create(['school_id' => $school->id, 'role' => 'teacher', 'name' => 'Teacher', 'email' => 'teacher@example.com', 'password' => 'password123']);
$subjectTeacher = User::create(['school_id' => $school->id, 'role' => 'teacher', 'name' => 'Subject', 'email' => 'subject@example.com', 'password' => 'password123']);
Auth::setUser($admin);
$class = Classroom::create(['name' => 'Class A']);
$other = Classroom::create(['name' => 'Class B']);
academicHit($admin, '/courses', 'POST', ['name' => 'Math', 'active' => 1], 302);
academicHit($admin, '/courses', 'POST', ['name' => 'Science', 'active' => 1], 302);
$math = Course::where('name', 'Math')->firstOrFail();
$science = Course::where('name', 'Science')->firstOrFail();
academicHit($admin, "/classes/{$class->id}/teacher", 'POST', ['teacher_id' => $teacher->id], 302);
foreach ([$class, $other] as $c) {
  academicHit($admin, "/classes/{$c->id}/assignments", 'POST', ['course_id' => $math->id, 'teacher_id' => $subjectTeacher->id], 302);
}
academicHit($admin, "/classes/{$class->id}/assignments", 'POST', ['course_id' => $science->id, 'teacher_id' => $subjectTeacher->id], 302);
Auth::setUser($admin);
$a = ClassCourseAssignment::where('classroom_id', $class->id)->where('course_id', $math->id)->firstOrFail();
$b = ClassCourseAssignment::where('classroom_id', $other->id)->firstOrFail();
$week = '2026-12-21';
$slot = ['day' => 1, 'assignment' => $a->id, 'start' => '09:00', 'end' => '10:00'];
academicHit($teacher, "/classes/{$class->id}/timetable/edit?week=$week");
academicHit($teacher, "/classes/{$class->id}/timetable", 'POST', ['week' => $week, 'action' => 'publish', 'slots' => [$slot]], 302);
academicHit($teacher, "/classes/{$class->id}/timetable", 'POST', ['week' => $week, 'action' => 'publish', 'slots' => [$slot]], 302);
academicHit($subjectTeacher, "/classes/{$class->id}?week=$week");
academicHit($subjectTeacher, "/classes/{$class->id}/attendance", 'POST', [], 403);
academicHit($subjectTeacher, "/classes/{$class->id}/timetable/edit?week=$week", 'GET', [], 403);
$slot['assignment'] = $b->id;
academicHit($admin, "/classes/{$other->id}/timetable", 'POST', ['week' => $week, 'action' => 'publish', 'slots' => [$slot]], 422);
academicHit($admin, "/classes/{$class->id}/assignments/{$a->id}/remove", 'POST', [], 422);
Carbon::setTestNow('2026-12-21 00:00:00');
$slot['assignment'] = $a->id;
academicHit($admin, "/classes/{$class->id}/timetable", 'POST', ['week' => $week, 'action' => 'publish', 'slots' => [$slot]], 422);
if (WeeklyTimetable::withoutGlobalScope('school')->count() !== 1) throw new RuntimeException('Unexpected schedule count');
Carbon::setTestNow();
echo "Academic assignments, conflict checks and deadlines passed.\n";
