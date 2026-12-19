<?php
// Generate an isolated local HTML preview for headless layout checks.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
$console->call('migrate', ['--force' => true]);
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $http->handle(Illuminate\Http\Request::create('/'));
if ($response->getStatusCode() !== 200) throw new RuntimeException('Landing page failed to render.');
$public = 'file:///'.str_replace('\\', '/', realpath(dirname(__DIR__).'/public'));
$html = str_replace(['href="/css/', 'src="/js/', 'src="/art/'],
  ['href="'.$public.'/css/', 'src="'.$public.'/js/', 'src="'.$public.'/art/'], $response->getContent());
$head = substr($html, 0, strpos($html, '<body class="product-site">'));
$start = strpos($html, '<section id="faq"');
$end = strpos($html, '</main>', $start);
if ($start === false || $end === false) throw new RuntimeException('FAQ section missing.');
$html = $head.'<body class="product-site"><main>'.substr($html, $start, $end - $start).'</main></body></html>';
file_put_contents(dirname(__DIR__).'/storage/app/spacing-preview.html', $html);
echo "Preview generated.\n";
