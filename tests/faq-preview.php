<?php
// Generate a local FAQ preview for browser layout checks.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $http->handle(Illuminate\Http\Request::create('/faq'));
if ($response->getStatusCode() !== 200) throw new RuntimeException('FAQ failed to render.');
$public = 'file:///'.str_replace('\\', '/', realpath(dirname(__DIR__).'/public'));
$html = str_replace(['href="/css/', 'src="/js/', 'src="/art/'],
  ['href="'.$public.'/css/', 'src="'.$public.'/js/', 'src="'.$public.'/art/'], $response->getContent());
file_put_contents(dirname(__DIR__).'/storage/app/faq-preview.html', $html);
echo "FAQ preview generated.\n";
