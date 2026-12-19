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
$secondStudent = $class->students()->create(['name' => 'Another Student']);
$assessment = $class->assessments()->create(['title' => 'Quiz', 'type' => 'test', 'max_marks' => 10, 'date' => today()]);
$fee = App\Models\Fee::create(['classroom_id' => $class->id, 'student_id' => $student->id, 'title' => 'Tuition', 'amount' => 100, 'due_date' => today()]);
$other = App\Models\School::create(['name' => 'Other Academy', 'active' => true, 'institution_type' => 'school']);
$otherUser = App\Models\User::create(['school_id' => $other->id, 'role' => 'admin', 'name' => 'Other Admin', 'email' => 'other@example.com', 'password' => 'password123']);
$portal = Illuminate\Support\Facades\URL::signedRoute('portal', $student);
$pay = Illuminate\Support\Facades\URL::signedRoute('pay', $fee);
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
foreach (['/dashboard', '/classes', '/classes/'.$class->id, '/fees', '/fees/calendar', '/teachers', '/settings', '/announcements'] as $path) {
    $response = $http->handle(Illuminate\Http\Request::create($path, 'GET'));
    echo $path.' '.$response->getStatusCode().PHP_EOL;
    if ($response->getStatusCode() !== 200) $failures++;
    $failures += checkPageIds($path, $response->getContent());
    if ($path === '/classes' && !preg_match('/name="capacity"[^>]*required/', $response->getContent())) {
        echo "New class form must require a capacity".PHP_EOL;
        $failures++;
    }
    if ($path === '/classes/'.$class->id && !preg_match('/<form id="termForm"[^>]*>.*?<input id="t_name" name="name" required/s', $response->getContent())) {
        echo "Term validation field is not connected to its form".PHP_EOL;
        $failures++;
    }
    if ($path === '/classes/'.$class->id && !str_contains($response->getContent(), 'id="s_capacity_override"')) {
        echo "Admin capacity approval control is missing".PHP_EOL;
        $failures++;
    }
    if ($path === '/classes/'.$class->id) {
        $missingCapacityClass = clone $class;
        $missingCapacityClass->setAttribute('capacity', null);
        $missingCapacityRequest = Illuminate\Http\Request::create($path, 'GET');
        $missingCapacityRequest->setUserResolver(fn () => $user);
        $missingCapacityView = app(App\Http\Controllers\ClassroomController::class)->show(
            $missingCapacityRequest, $missingCapacityClass);
        $missingCapacityHtml = $missingCapacityView->render();
        if (!str_contains($missingCapacityHtml, 'const classCapacity=60;')
            || str_contains($missingCapacityHtml, '>= ;')) {
            echo "Missing class capacity must render a valid capacity check".PHP_EOL;
            $failures++;
        }
        if (in_array('--scripts', $argv, true)) {
            preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $missingCapacityHtml, $matches);
            foreach ($matches[1] as $i => $js) {
                if (trim($js) !== '') $scripts[$path.' missing-capacity script '.$i] = $js;
            }
        }
    }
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
$receiptPayment = App\Models\Payment::firstOrFail();
$receiptPage = $http->handle(Illuminate\Http\Request::create(
    Illuminate\Support\Facades\URL::signedRoute('receipt', $receiptPayment), 'GET'));
$receiptPdf = $http->handle(Illuminate\Http\Request::create(
    Illuminate\Support\Facades\URL::signedRoute('receipt.download', $receiptPayment), 'GET'));
$unsignedReceiptPdf = $http->handle(Illuminate\Http\Request::create('/r/'.$receiptPayment->id.'/download', 'GET'));
if ($receiptPage->getStatusCode() !== 200 || !str_contains($receiptPage->getContent(), 'Download PDF')
    || !str_contains($receiptPage->getContent(), 'Share receipt')) {
    echo "Receipt page must provide download and share actions".PHP_EOL;
    $failures++;
}
if (in_array('--scripts', $argv, true)) {
    preg_match_all('/<script\b[^>]*>(.*?)<\/script>/is', $receiptPage->getContent(), $receiptScripts);
    foreach ($receiptScripts[1] as $i => $js) {
        if (trim($js) !== '') $scripts['receipt script '.$i] = $js;
    }
}
if ($receiptPdf->getStatusCode() !== 200 || !str_starts_with($receiptPdf->getContent(), '%PDF-')
    || !str_contains($receiptPdf->headers->get('Content-Disposition', ''), $receiptPayment->receipt_no.'.pdf')) {
    echo "Signed receipt download must return a named PDF".PHP_EOL;
    $failures++;
}
if ($unsignedReceiptPdf->getStatusCode() !== 403) {
    echo "Receipt PDF must require a signed link".PHP_EOL;
    $failures++;
}
$teacher = App\Models\User::create(['school_id' => $school->id, 'role' => 'teacher', 'name' => 'Teacher', 'email' => 'teacher@example.com', 'password' => 'password123']);
$accountant = App\Models\User::create(['school_id' => $school->id, 'role' => 'accountant', 'name' => 'Accountant', 'email' => 'accountant@example.com', 'password' => 'password123']);
$super = App\Models\User::create(['role' => 'superadmin', 'name' => 'Platform Admin', 'email' => 'platform@example.com', 'password' => 'password123']);
$checks = [
    [$user, '/classes', 'POST', ['name' => 'Missing capacity'], 422],
    [$user, '/classes', 'POST', ['name' => 'Capacity test', 'capacity' => 25], 302],
    [$teacher, '/classes/'.$class->id, 'GET', [], 403],
    [$accountant, '/dashboard', 'GET', [], 200],
    [$accountant, '/classes', 'GET', [], 403],
    [$accountant, '/fees/calendar', 'GET', [], 403],
    [$super, '/super', 'GET', [], 200],
    [$super, '/company/invoices/calendar', 'GET', [], 200],
    [$super, '/super/schools', 'GET', [], 200],
    [$user, '/super/schools', 'GET', [], 403],
    [$super, '/super/packages', 'GET', [], 200],
    [$super, '/announcements', 'GET', [], 200],
    [$user, '/classes/'.$class->id.'/attendance', 'POST', ['date' => today()->toDateString(), 'status' => [$student->id => 'present']], 200],
    [$user, '/classes/'.$class->id.'/attendance', 'POST', ['date' => today()->toDateString(), 'status' => [999999 => 'present']], 422],
    [$user, '/fees', 'POST', ['classroom_id' => $class->id, 'student_id' => 999999, 'title' => 'Test', 'amount' => 10, 'due_date' => today()->toDateString()], 422],
    [$user, '/classes/'.$class->id.'/capacity', 'POST', ['capacity' => 2], 302],
    [$user, '/classes/'.$class->id.'/assessments', 'POST', ['title' => 'New quiz', 'type' => 'test', 'max_marks' => 20, 'date' => today()->toDateString()], 200],
    [$user, '/classes/'.$class->id.'/students', 'POST', ['name' => 'Third learner'], 422],
    [$user, '/classes/'.$class->id.'/students', 'POST', ['name' => 'Third learner', 'capacity_override' => 1], 200],
    [$user, '/classes/'.$class->id.'/notes', 'POST', ['type' => 'homework', 'title' => 'Reading', 'due_date' => today()->toDateString(), 'student_ids' => []], 200],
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
$multiNoteResponse = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'/notes', 'POST', [
    'type' => 'note', 'title' => 'Selected learners', 'due_date' => today()->toDateString(),
    'student_ids' => [$student->id, $secondStudent->id],
], [], [], ['HTTP_ACCEPT' => 'application/json']));
$multiNotes = App\Models\Note::where('title', 'Selected learners')->orderBy('student_id')->get();
if ($multiNoteResponse->getStatusCode() !== 200 || $multiNotes->pluck('student_id')->all() !== [$student->id, $secondStudent->id]) {
    echo "A note for multiple students must create one targeted note per student".PHP_EOL;
    $failures++;
}
$otherClass = App\Models\Classroom::create(['school_id' => $school->id, 'name' => 'Grade 2', 'capacity' => 60]);
$otherClassStudent = $otherClass->students()->create(['name' => 'Not in Grade 1']);
$wrongClassNote = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'/notes', 'POST', [
    'type' => 'note', 'title' => 'Wrong class target', 'student_ids' => [$otherClassStudent->id],
], [], [], ['HTTP_ACCEPT' => 'application/json']));
if ($wrongClassNote->getStatusCode() !== 422 || App\Models\Note::where('title', 'Wrong class target')->exists()) {
    echo "Notes must reject students outside the current class".PHP_EOL;
    $failures++;
}
$course = App\Models\Course::create(['school_id' => $school->id, 'name' => 'Math', 'active' => true]);
$assignment = App\Models\ClassCourseAssignment::create([
    'school_id' => $school->id, 'classroom_id' => $class->id, 'course_id' => $course->id, 'teacher_id' => $teacher->id,
]);
$weekStart = today()->startOfWeek(\Carbon\Carbon::MONDAY);
$schedule = App\Models\WeeklyTimetable::create([
    'school_id' => $school->id, 'classroom_id' => $class->id, 'week_start' => $weekStart->toDateString(), 'status' => 'published',
]);
App\Models\TimetableSlot::create([
    'weekly_timetable_id' => $schedule->id, 'assignment_id' => $assignment->id,
    'day' => today()->isoWeekday(), 'starts_at' => '09:00:00', 'ends_at' => '10:00:00',
]);
App\Models\TimetableSlot::create([
    'weekly_timetable_id' => $schedule->id, 'assignment_id' => $assignment->id,
    'day' => today()->isoWeekday(), 'starts_at' => '10:00:00', 'ends_at' => '11:00:00',
]);
$earlyClosure = $http->handle(Illuminate\Http\Request::create('/school-calendar/closures', 'POST', [
    'date' => today()->toDateString(), 'mode' => 'early_close', 'close_time' => '09:30',
    'title' => 'Afternoon closure', 'notify' => 0,
], [], [], ['HTTP_ACCEPT' => 'application/json']));
if ($earlyClosure->getStatusCode() !== 200) {
    echo "School admin must be able to save an early closure".PHP_EOL;
    $failures++;
}
$classCalendar = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'/calendar/events?month='.today()->format('Y-m'), 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']));
$classCalendarEvents = json_decode($classCalendar->getContent(), true)['events'] ?? [];
$classCalendarTypes = array_column($classCalendarEvents, 'type');
if ($classCalendar->getStatusCode() !== 200 || !in_array('homework', $classCalendarTypes, true)
    || !in_array('note', $classCalendarTypes, true) || !in_array('assessment', $classCalendarTypes, true)
    || !in_array('attendance', $classCalendarTypes, true) || !in_array('early-closure', $classCalendarTypes, true)
    || !in_array('shortened-period', $classCalendarTypes, true) || !in_array('cancelled-period', $classCalendarTypes, true)) {
    echo "Class calendar must show closure, shortened, and cancelled timetable events".PHP_EOL;
    $failures++;
}
$weeklyTimetablePage = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'?week='.$weekStart->toDateString(), 'GET'));
if ($weeklyTimetablePage->getStatusCode() !== 200 || !str_contains($weeklyTimetablePage->getContent(), 'Afternoon closure')
    || !str_contains($weeklyTimetablePage->getContent(), 'School closes at 9:30 AM')
    || !str_contains($weeklyTimetablePage->getContent(), '9:00 AM–9:30 AM')
    || !str_contains($weeklyTimetablePage->getContent(), 'Ends early')) {
    echo "Weekly timetable must show early closure details and mark shortened periods".PHP_EOL;
    $failures++;
}
$allDayClosure = $http->handle(Illuminate\Http\Request::create('/school-calendar/closures', 'POST', [
    'date' => today()->toDateString(), 'mode' => 'all_day', 'title' => 'School holiday', 'notify' => 0,
], [], [], ['HTTP_ACCEPT' => 'application/json']));
$allDayEvents = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'/calendar/events?month='.today()->format('Y-m'), 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']));
$allDayTypes = array_column(json_decode($allDayEvents->getContent(), true)['events'] ?? [], 'type');
if ($allDayClosure->getStatusCode() !== 200 || !in_array('closure', $allDayTypes, true)
    || count(array_filter($allDayTypes, fn ($type) => $type === 'cancelled-period')) < 2) {
    echo "All-day closures must cancel every period in the class calendar (save ".$allDayClosure->getStatusCode().'; events '.implode(',', $allDayTypes).')'.PHP_EOL;
    $failures++;
}
$allDayTimetable = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'?week='.$weekStart->toDateString(), 'GET'));
if ($allDayTimetable->getStatusCode() !== 200 || !str_contains($allDayTimetable->getContent(), 'School holiday')
    || !str_contains($allDayTimetable->getContent(), 'School closed all day')) {
    echo "All-day leave must be marked on the weekly timetable".PHP_EOL;
    $failures++;
}
$removeClosure = $http->handle(Illuminate\Http\Request::create('/school-calendar/closures', 'POST', [
    'date' => today()->toDateString(), 'mode' => 'remove',
], [], [], ['HTTP_ACCEPT' => 'application/json']));
if ($removeClosure->getStatusCode() !== 200 || App\Models\SchoolCalendarClosure::whereDate('date', today())->exists()) {
    echo "School admin must be able to remove a closure (".$removeClosure->getStatusCode().')'.PHP_EOL;
    $failures++;
}
Illuminate\Support\Facades\Auth::setUser($teacher);
$teacherClosure = $http->handle(Illuminate\Http\Request::create('/school-calendar/closures', 'POST', [
    'date' => today()->toDateString(), 'mode' => 'all_day', 'title' => 'Teacher closure attempt',
], [], [], ['HTTP_ACCEPT' => 'application/json']));
if ($teacherClosure->getStatusCode() !== 403) {
    echo "Only school admins may create school closures".PHP_EOL;
    $failures++;
}
$subjectPage = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'#calendar', 'GET'));
if ($subjectPage->getStatusCode() !== 200 || !str_contains($subjectPage->getContent(), 'data-calendar-widget')) {
    echo "Subject teachers must have the class calendar".PHP_EOL;
    $failures++;
}
$teacherCalendar = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'/calendar/events?month='.today()->format('Y-m'), 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']));
if ($teacherCalendar->getStatusCode() !== 200) {
    echo "Subject teachers must be able to load class calendar events".PHP_EOL;
    $failures++;
}
Illuminate\Support\Facades\Auth::setUser($user);
$feeCalendar = $http->handle(Illuminate\Http\Request::create('/fees/calendar/events?month='.today()->format('Y-m'), 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']));
$feeCalendarEvents = json_decode($feeCalendar->getContent(), true)['events'] ?? [];
$feeCalendarTypes = array_column($feeCalendarEvents, 'type');
if ($feeCalendar->getStatusCode() !== 200 || !in_array('fee-due', $feeCalendarTypes, true)
    || !in_array('fee-payment', $feeCalendarTypes, true)) {
    echo "School payment calendar must include fee due dates and recorded payments".PHP_EOL;
    $failures++;
}
$companyInvoice = App\Models\CompanyInvoice::create([
    'school_id' => $school->id, 'package_name' => 'Test package', 'institution_type' => 'school',
    'period' => 'monthly', 'period_start' => today()->startOfMonth()->toDateString(),
    'period_end' => today()->endOfMonth()->toDateString(), 'due_on' => today()->toDateString(), 'amount' => 100,
]);
App\Models\CompanyPayment::create([
    'school_id' => $school->id, 'amount' => 50, 'paid_on' => today()->toDateString(),
    'method' => 'cash', 'reference' => 'CAL-TEST-1', 'recorded_by' => $super->id,
]);
Illuminate\Support\Facades\Auth::setUser($super);
$platformCalendar = $http->handle(Illuminate\Http\Request::create('/company/invoices/calendar/events?month='.today()->format('Y-m'), 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']));
$platformCalendarEvents = json_decode($platformCalendar->getContent(), true)['events'] ?? [];
$platformCalendarTypes = array_column($platformCalendarEvents, 'type');
if ($platformCalendar->getStatusCode() !== 200 || !in_array('invoice-due', $platformCalendarTypes, true)
    || !in_array('platform-payment', $platformCalendarTypes, true)) {
    echo "Super-admin payment calendar must include invoice due dates and received payments".PHP_EOL;
    $failures++;
}
Illuminate\Support\Facades\Auth::setUser($user);
if (App\Models\Attendance::withoutGlobalScopes()->count() !== 1) $failures++;
Illuminate\Support\Facades\Auth::setUser($user);
$fullAdmission = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'/students', 'POST',
    ['name' => 'Unapproved learner'], [], [], ['HTTP_ACCEPT' => 'application/json']));
$fullAdmissionErrors = json_decode($fullAdmission->getContent(), true);
if ($fullAdmission->getStatusCode() !== 422 || !isset($fullAdmissionErrors['errors']['name'])) {
    echo 'Full-class admission must return a field validation error'.PHP_EOL;
    $failures++;
}
$class->update(['teacher_id' => $teacher->id]);
Illuminate\Support\Facades\Auth::setUser($teacher);
$teacherOverride = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'/students', 'POST',
    ['name' => 'Unapproved learner', 'capacity_override' => 1], [], [], ['HTTP_ACCEPT' => 'application/json']));
if ($teacherOverride->getStatusCode() !== 403) {
    echo 'Teacher must not override class capacity'.PHP_EOL;
    $failures++;
}
Illuminate\Support\Facades\Auth::setUser($user);
$lowerCapacity = $http->handle(Illuminate\Http\Request::create('/classes/'.$class->id.'/capacity', 'POST',
    ['capacity' => 2], [], [], ['HTTP_ACCEPT' => 'application/json']));
if ($lowerCapacity->getStatusCode() !== 422) {
    echo 'Capacity must not be reduced below current enrollment'.PHP_EOL;
    $failures++;
}
if (in_array('--scripts', $argv, true)) {
    file_put_contents(__DIR__.'/../storage/app/smoke-scripts.json', json_encode($scripts, JSON_THROW_ON_ERROR));
}
if (in_array('--ui', $argv, true)) {
    file_put_contents(__DIR__.'/../storage/app/smoke-page-ids.json', json_encode($pageIds, JSON_THROW_ON_ERROR));
}
exit($failures ? 1 : 0);
