<?php
// Run with php tests/website-leads.php. Uses isolated in-memory SQLite.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
    'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);

use App\Models\{SalesLead, User, WebsiteContent};
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
function websiteHit($http, $path, $method = 'GET', $data = [], $files = []) {
    $response = $http->handle(Request::create($path, $method, $data, [], $files));
    if ($response->getStatusCode() >= 400) throw new RuntimeException($path.' returned '.$response->getStatusCode());
    return $response;
}
websiteHit($http, '/about');
websiteHit($http, '/contact');
websiteHit($http, '/contact', 'POST', ['name' => 'Test Contact', 'email' => 'contact@example.test',
    'institution' => 'Test Academy', 'message' => 'Please arrange a demo.']);
$lead = SalesLead::firstOrFail();
$sales = User::create(['name' => 'Sales Agent', 'email' => 'sales@example.test', 'password' => 'test-password',
    'role' => 'company_staff', 'company_department' => 'sales', 'company_enabled' => true,
    'company_permissions' => ['institutions.view', 'institutions.create']]);
Auth::setUser($sales);
websiteHit($http, '/company/leads');
websiteHit($http, '/company/leads/'.$lead->id.'/convert', 'POST', ['school' => 'Test Academy',
    'type' => 'school', 'name' => 'Test Contact', 'email' => 'contact@example.test',
    'password' => 'test-password-123', 'password_confirmation' => 'test-password-123']);
if ($lead->fresh()->converted_by != $sales->id || !$lead->fresh()->school_id) throw new RuntimeException('Conversion was not recorded');
$super = User::create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'test-password', 'role' => 'superadmin']);
Auth::setUser($super);
websiteHit($http, '/super/website');
$content = WebsiteContent::current();
$content['about_title'] = 'Our institution platform';
$content['team'] = [['name' => 'Team Member', 'role' => 'Director', 'bio' => 'Test bio']];
websiteHit($http, '/super/website', 'POST', $content);
if (WebsiteContent::current()['team'][0]['name'] !== 'Team Member') throw new RuntimeException('Website content was not saved');
Storage::fake('public');
$content = WebsiteContent::current();
$portrait = UploadedFile::fake()->image('portrait.jpg', 100, 100);
websiteHit($http, '/super/website', 'POST', $content, ['team' => [0 => ['image' => $portrait]]]);
$imagePath = WebsiteContent::current()['team'][0]['image'] ?? null;
if (!$imagePath || !Storage::disk('public')->exists($imagePath)) throw new RuntimeException('Team member photo was not stored');
if (!str_contains(websiteHit($http, '/about')->getContent(), Storage::disk('public')->url($imagePath))) {
    throw new RuntimeException('Team member photo was not rendered on About page');
}
$editorHtml = websiteHit($http, '/super/website')->getContent();
if (!str_contains($editorHtml, Storage::disk('public')->url($imagePath))
    || !str_contains($editorHtml, 'class="card team-member-editor"')
    || !str_contains($editorHtml, 'enctype="multipart/form-data"')) {
    throw new RuntimeException('Team member editor or photo was not rendered correctly');
}
$invalidPhoto = UploadedFile::fake()->create('not-an-image.txt', 10, 'text/plain');
websiteHit($http, '/super/website', 'POST', WebsiteContent::current(), ['team' => [0 => ['image' => $invalidPhoto]]]);
$invalidEditorHtml = websiteHit($http, '/super/website')->getContent();
if (preg_match('/name="team\[0\]\[image\]"[^>]*>.*?<span class="field-error" role="alert">.*?<\/span>/s', $invalidEditorHtml) !== 1) {
    throw new RuntimeException('Team member photo validation was not rendered under its field');
}
websiteHit($http, '/super/website', 'POST', WebsiteContent::current());
if (WebsiteContent::current()['team'][0]['image'] !== $imagePath) throw new RuntimeException('Existing team photo was not retained');
$replacement = UploadedFile::fake()->image('replacement.png', 100, 100);
websiteHit($http, '/super/website', 'POST', WebsiteContent::current(), ['team' => [0 => ['image' => $replacement]]]);
$replacementPath = WebsiteContent::current()['team'][0]['image'] ?? null;
if (!$replacementPath || $replacementPath === $imagePath || !Storage::disk('public')->exists($replacementPath)
    || Storage::disk('public')->exists($imagePath)) throw new RuntimeException('Replacing the team photo failed');
$content = WebsiteContent::current();
$content['team'] = [];
websiteHit($http, '/super/website', 'POST', $content);
if (Storage::disk('public')->exists($replacementPath)) throw new RuntimeException('Removed team photo was not deleted');
Storage::disk('public')->deleteDirectory('team-members');
echo "Website content and lead conversion passed.\n";
