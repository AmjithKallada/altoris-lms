<?php
// Run with php tests/smoke.php. Uses an isolated in-memory database.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$failures = 0;
$scripts = [];
$pageIds = [];
function pageIds(string $html): array {
    $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
    preg_match_all('/\sid=["\']([^"\']+)["\']/i', $html, $matches);
    return $matches[1];
}
function checkPageIds(string $page, string $html): int {
    // Ignore script bodies, where HTML fragments may appear as strings.
    $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
    preg_match_all('/\sid=["\']([^"\']+)["\']/i', $html, $matches);
    $duplicates = array_filter(array_count_values($matches[1]), fn($count) => $count > 1);
    foreach ($duplicates as $id => $count) echo "$page duplicate id $id ($count)".PHP_EOL;
    return count($duplicates);
}
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null, 'database.connections.sqlite.database' => ':memory:',
    'session.driver' => 'array', 'cache.default' => 'array', 'app.debug' => true]);
$kernel->call('migrate', ['--force' => true]);
$school = App\Models\School::create(['name' => 'Test Academy', 'active' => true, 'institution_type' => 'school']);
$user = App\Models\User::create(['school_id' => $school->id, 'role' => 'admin', 'name' => 'Test Admin', 'email' => 'test@example.com', 'password' => 'password123']);
Illuminate\Support\Facades\Auth::setUser($user);
$class = App\Models\Classroom::create(['name' => 'Grade 1']);
$student = $class->students()->create(['name' => 'Test Student']);
$class->students()->create(['name' => 'Another Student']);
$assessment = $class->assessments()->create(['title' => 'Quiz', 'type' => 'test', 'max_marks' => 10, 'date' => today()]);
$fee = App\Models\Fee::create(['classroom_id' => $class->id, 'student_id' => $student->id, 'title' => 'Tuition', 'amount' => 100, 'due_date' => today()]);
$other = App\Models\School::create(['name' => 'Other Academy', 'active' => true, 'institution_type' => 'school']);
$otherUser = App\Models\User::create(['school_id' => $other->id, 'role' => 'admin', 'name' => 'Other Admin', 'email' => 'other@example.com', 'password' => 'password123']);
$portal = Illuminate\Support\Facades\URL::signedRoute('portal', $student);
$pay = Illuminate\Support\Facades\URL::signedRoute('pay', $fee);
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
foreach (['/dashboard', '/classes', '/classes/'.$class->id, '/fees', '/teachers', '/settings', '/announcements'] as $path) {
    $response = $http->handle(Illuminate\Http\Request::create($path, 'GET'));
    echo $path.' '.$response->getStatusCode().PHP_EOL;
    if ($response->getStatusCode() !== 200) $failures++;
    $failures += checkPageIds($path, $response->getContent());
    if (in_array('--ui', $argv, true)) $pageIds[$path] = pageIds($response->getContent());
    if ($path === '/classes/'.$class->id && in_array('--ui', $argv, true)) {
        $doc = new DOMDocument();
        @$doc->loadHTML($response->getContent());
        $elements = [];
        foreach ($doc->getElementsByTagName('*') as $el) {
            $attrs = [];
            foreach ($el->attributes as $attr) $attrs[$attr->name] = $attr->value;
            $elements[] = ['tag' => $el->tagName, 'attrs' => $attrs];
        }
        file_put_contents(__DIR__.'/../storage/app/smoke-class-ui.json', json_encode($elements, JSON_THROW_ON_ERROR));
    }
    if (in_array('--scripts', $argv, true)) {
        preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $response->getContent(), $matches);
        foreach ($matches[1] as $i => $js) if (trim($js) !== '') $scripts[$path.' script '.$i] = $js;
    }
}
Illuminate\Support\Facades\Auth::setUser($otherUser);
foreach ([$portal, $pay] as $url) {
    $response = $http->handle(Illuminate\Http\Request::create($url, 'GET'));
    echo 'Signed public page '.$response->getStatusCode().PHP_EOL;
    if ($response->getStatusCode() !== 200) $failures++;
}
Illuminate\Support\Facades\Auth::setUser($user);
foreach ([
    ['/fees/'.$fee->id.'/pay', ['amount' => '60', 'method' => 'cash', 'paid_on' => today()->toDateString()], 200],
    ['/fees/'.$fee->id.'/pay', ['amount' => '60', 'method' => 'cash', 'paid_on' => today()->toDateString()], 422],
    ['/assessments/'.$assessment->id.'/scores', ['marks' => [$student->id => 8]], 200],
    ['/assessments/'.$assessment->id.'/scores', ['marks' => [$student->id => '']], 200],
] as [$path, $data, $expected]) {
    $response = $http->handle(Illuminate\Http\Request::create($path, 'POST', $data, [], [], ['HTTP_ACCEPT' => 'application/json']));
    echo $path.' '.$response->getStatusCode().' expected '.$expected.PHP_EOL;
    if ($response->getStatusCode() !== $expected) $failures++;
}
echo 'Payments: '.App\Models\Payment::count().'; scores: '.App\Models\Score::count().PHP_EOL;
if (App\Models\Payment::count() !== 1 || App\Models\Score::count() !== 0) $failures++;
$teacher = App\Models\User::create(['school_id' => $school->id, 'role' => 'teacher', 'name' => 'Teacher', 'email' => 'teacher@example.com', 'password' => 'password123']);
$accountant = App\Models\User::create(['school_id' => $school->id, 'role' => 'accountant', 'name' => 'Accountant', 'email' => 'accountant@example.com', 'password' => 'password123']);
$super = App\Models\User::create(['role' => 'superadmin', 'name' => 'Platform Admin', 'email' => 'platform@example.com', 'password' => 'password123']);
$checks = [
    [$teacher, '/classes/'.$class->id, 'GET', [], 403],
    [$accountant, '/dashboard', 'GET', [], 200],
    [$accountant, '/classes', 'GET', [], 403],
    [$super, '/super', 'GET', [], 200],
    [$super, '/super/schools', 'GET', [], 200],
    [$user, '/super/schools', 'GET', [], 403],
    [$super, '/super/packages', 'GET', [], 200],
    [$super, '/announcements', 'GET', [], 200],
    [$user, '/classes/'.$class->id.'/attendance', 'POST', ['date' => today()->toDateString(), 'status' => [$student->id => 'present']], 200],
    [$user, '/classes/'.$class->id.'/attendance', 'POST', ['date' => today()->toDateString(), 'status' => [999999 => 'present']], 422],
    [$user, '/fees', 'POST', ['classroom_id' => $class->id, 'student_id' => 999999, 'title' => 'Test', 'amount' => 10, 'due_date' => today()->toDateString()], 422],
    [$user, '/classes/'.$class->id.'/assessments', 'POST', ['title' => 'New quiz', 'type' => 'test', 'max_marks' => 20, 'date' => today()->toDateString()], 200],
    [$user, '/classes/'.$class->id.'/students', 'POST', ['name' => 'Second learner'], 200],
    [$user, '/classes/'.$class->id.'/notes', 'POST', ['type' => 'homework', 'title' => 'Reading'], 200],
    [$user, '/classes/'.$class->id.'/terms', 'POST', ['name' => 'Term 1'], 200],
];
foreach ($checks as [$actor, $path, $method, $data, $expected]) {
    Illuminate\Support\Facades\Auth::setUser($actor);
    $response = $http->handle(Illuminate\Http\Request::create($path, $method, $data, [], [], ['HTTP_ACCEPT' => 'application/json']));
    echo $actor->role.' '.$path.' '.$response->getStatusCode().' expected '.$expected.PHP_EOL;
    if ($response->getStatusCode() !== $expected) $failures++;
    if ($method === 'GET' && $expected === 200) $failures += checkPageIds($actor->role.' '.$path, $response->getContent());
    if ($method === 'GET' && $expected === 200 && in_array('--ui', $argv, true)) $pageIds[$actor->role.' '.$path] = pageIds($response->getContent());
    if ($method === 'GET' && $expected === 200 && in_array('--scripts', $argv, true)) {
        preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $response->getContent(), $matches);
        foreach ($matches[1] as $i => $js) if (trim($js) !== '') $scripts[$actor->role.' '.$path.' script '.$i] = $js;
    }
}
if (App\Models\Attendance::withoutGlobalScopes()->count() !== 1) $failures++;
if (in_array('--scripts', $argv, true)) {
    file_put_contents(__DIR__.'/../storage/app/smoke-scripts.json', json_encode($scripts, JSON_THROW_ON_ERROR));
}
if (in_array('--ui', $argv, true)) {
    file_put_contents(__DIR__.'/../storage/app/smoke-page-ids.json', json_encode($pageIds, JSON_THROW_ON_ERROR));
}
exit($failures ? 1 : 0);
