<?php
// Generate local previews of the institute settings and staff directory.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
$school = App\Models\School::create(['name' => 'North Academy', 'brand_color' => '#047857']);
$admin = App\Models\User::create(['school_id' => $school->id, 'role' => 'admin', 'name' => 'Alex Morgan', 'email' => 'alex@example.test', 'password' => 'password123']);
App\Models\User::create(['school_id' => $school->id, 'role' => 'teacher', 'name' => 'Sam Lee', 'email' => 'sam@example.test', 'password' => 'password123']);
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
Illuminate\Support\Facades\Auth::setUser($admin);
$public = 'file:///'.str_replace('\\', '/', realpath(dirname(__DIR__).'/public'));
foreach (['settings', 'teachers'] as $page) {
  $response = $http->handle(Illuminate\Http\Request::create('/'.$page));
  if ($response->getStatusCode() !== 200) throw new RuntimeException('Preview failed: '.$page);
  $html = str_replace(['href="/css/', 'src="/js/', 'src="/jquery.min.js'],
    ['href="'.$public.'/css/', 'src="'.$public.'/js/', 'src="'.$public.'/jquery.min.js'], $response->getContent());
  file_put_contents(dirname(__DIR__).'/storage/app/institute-'.$page.'.html', $html);
}
