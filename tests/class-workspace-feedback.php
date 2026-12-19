<?php
// Run with php tests/class-workspace-feedback.php. Uses isolated SQLite and fake HTTP.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array',
  'messaging.sid' => 'test', 'messaging.token' => 'test', 'messaging.wa_from' => '+10000000000']);
$console->call('migrate', ['--force' => true]);
use App\Models\{School, User, Classroom, Course, ClassCourseAssignment, Student, CompanyTicket};
use Illuminate\Support\Facades\{Auth, Http};
Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'test'], 201)]);
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
function workspaceHit($user, $path, $method = 'GET', $data = [], $status = 200) {
  global $http;
  Auth::setUser($user);
  $response = $http->handle(Illuminate\Http\Request::create($path, $method, $data, [], [], ['HTTP_ACCEPT' => 'application/json']));
  if ($response->getStatusCode() !== $status) throw new RuntimeException($path.' returned '.$response->getStatusCode().' instead of '.$status);
  return $response;
}
$school = School::create(['name' => 'North', 'active' => true, 'notify_channels' => 'whatsapp,email']);
$other = School::create(['name' => 'South', 'active' => true]);
$make = fn($name, $role, $schoolId) => User::create(['name' => $name, 'email' => strtolower($name).'@test.example',
  'password' => 'password123', 'role' => $role, 'school_id' => $schoolId]);
$admin = $make('Admin', 'admin', $school->id);
$teacher = $make('Teacher', 'teacher', $school->id);
$subject = $make('Subject', 'teacher', $school->id);
$super = $make('Super', 'superadmin', null);
Auth::setUser($admin);
$class = Classroom::create(['name' => 'Class A', 'teacher_id' => $teacher->id]);
$otherClass = Classroom::create(['name' => 'Class B']);
$course = Course::create(['name' => 'Math', 'active' => true]);
$assignment = ClassCourseAssignment::create(['classroom_id' => $class->id, 'course_id' => $course->id, 'teacher_id' => $subject->id, 'active' => true]);
Student::create(['classroom_id' => $class->id, 'name' => 'Student', 'parent_phone' => '+15555550123']);
$week = now()->startOfWeek(Illuminate\Support\Carbon::MONDAY)->addWeek()->toDateString();
workspaceHit($teacher, '/dashboard', 'GET', [], 302);
workspaceHit($subject, '/classes/'.$class->id.'?week='.$week);
workspaceHit($teacher, '/classes/'.$otherClass->id, 'GET', [], 403);
workspaceHit($teacher, '/announcements', 'GET', [], 403);
workspaceHit($teacher, '/classes/'.$class->id.'/timetable', 'POST', ['week' => $week, 'action' => 'publish',
  'slots' => [['day' => 1, 'assignment' => $assignment->id, 'start' => '09:00', 'end' => '10:00']]], 302);
$html = workspaceHit($teacher, '/classes/'.$class->id.'?week='.$week)->getContent();
if (!str_contains($html, 'Open WhatsApp share') || !str_contains($html, 'Weekly timetable')) throw new RuntimeException('Share controls missing');
workspaceHit($subject, '/classes/'.$class->id.'/timetable/send', 'POST', ['week' => $week, 'channels' => ['whatsapp']], 403);
workspaceHit($teacher, '/classes/'.$class->id.'/timetable/send', 'POST', ['week' => $week, 'channels' => ['whatsapp']], 302);
Http::assertSentCount(1);
workspaceHit($teacher, '/feedback', 'POST', ['classroom_id' => $class->id, 'type' => 'feature_request',
  'subject' => 'Calendar export', 'details' => 'Please consider calendar export.'], 302);
workspaceHit($teacher, '/feedback', 'POST', ['classroom_id' => $otherClass->id, 'type' => 'complaint',
  'subject' => 'Other class', 'details' => 'Unauthorized'], 403);
$ticket = CompanyTicket::firstOrFail();
workspaceHit($super, '/company/support');
workspaceHit($super, '/company/support/'.$ticket->id.'/reply', 'POST', ['body' => 'Thank you. We will consider this alongside our product priorities.'], 302);
$html = workspaceHit($teacher, '/classes/'.$class->id)->getContent();
if (!str_contains($html, 'We will consider this alongside our product priorities.')) throw new RuntimeException('Support response missing');
echo "Class workspace, timetable sharing and feedback handoff passed.\n";
