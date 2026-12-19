<?php
// Run with php tests/automation-studio.php. Uses isolated SQLite and fake API responses.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array',
  'assistant.api_key' => null]);
$console->call('migrate', ['--force' => true]);
use App\Models\{School, User, Classroom, Student, Note};
use Illuminate\Support\Facades\{Auth, Http};
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
function studioHit($user, $path, $method = 'GET', $data = [], $status = 200) {
  global $http;
  Auth::setUser($user);
  $response = $http->handle(Illuminate\Http\Request::create($path, $method, $data, [], [], ['HTTP_ACCEPT' => 'application/json']));
  if ($response->getStatusCode() !== $status) throw new RuntimeException($path.' returned '.$response->getStatusCode().' instead of '.$status);
  return $response;
}
$school = School::create(['name' => 'North', 'active' => true]);
$other = School::create(['name' => 'South', 'active' => true]);
$admin = User::create(['school_id' => $school->id, 'role' => 'admin', 'name' => 'Admin', 'email' => 'admin@test.example', 'password' => 'password123']);
$teacher = User::create(['school_id' => $school->id, 'role' => 'teacher', 'name' => 'Teacher', 'email' => 'teacher@test.example', 'password' => 'password123']);
Auth::setUser($admin);
$class = Classroom::create(['name' => 'Class A', 'teacher_id' => $teacher->id]);
$foreign = Classroom::create(['name' => 'Other class', 'school_id' => $other->id]);
Student::create(['name' => 'Student', 'classroom_id' => $class->id]);
Note::create(['classroom_id' => $class->id, 'type' => 'homework', 'title' => 'Fractions worksheet', 'due_date' => today()->addDay()]);
$html = studioHit($admin, '/assistant')->getContent();
if (!str_contains($html, 'AI Chatbot') || !str_contains($html, 'Suggested actions')) throw new RuntimeException('Studio missing');
studioHit($teacher, '/assistant', 'GET', [], 403);
studioHit($teacher, '/classes/'.$foreign->id.'/assistant', 'GET', [], 404);
$html = studioHit($teacher, '/classes/'.$class->id.'/assistant')->getContent();
if (!str_contains($html, 'Fractions worksheet') || !str_contains($html, 'Prepare from class data')) throw new RuntimeException('Prepared class draft missing');
$url = '/classes/'.$class->id.'/assistant/draft';
$result = studioHit($teacher, $url, 'POST', ['type' => 'homework', 'mode' => 'template', 'context' => 'Due Friday'])->getData(true);
if (!str_contains($result['draft'], 'Due Friday')) throw new RuntimeException('Template failed');
studioHit($teacher, $url, 'POST', ['type' => 'homework', 'mode' => 'ai', 'consent' => 1], 503);
config(['assistant.api_key' => 'test-key']);
Http::fake(['api.openai.com/*' => Http::response(['output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Please review Friday’s homework.']]]]], 200)]);
studioHit($teacher, $url, 'POST', ['type' => 'homework', 'mode' => 'ai'], 422);
Http::assertNothingSent();
$result = studioHit($teacher, $url, 'POST', ['type' => 'homework', 'mode' => 'ai', 'consent' => 1, 'context' => 'Homework due Friday'])->getData(true);
if ($result['draft'] !== 'Please review Friday’s homework.') throw new RuntimeException('AI draft failed');
Http::assertSentCount(1);
echo "Automation studio, access and draft flows passed.\n";
