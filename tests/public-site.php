<?php
// Run with php tests/public-site.php. Uses an isolated SQLite database.
require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$console = $app->make(Illuminate\Contracts\Console\Kernel::class);
$console->bootstrap();
set_exception_handler(function (Throwable $e) { fwrite(STDERR, $e->getMessage().PHP_EOL); exit(1); });
$app->instance('env', 'testing');
config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
  'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array',
  'app.url' => 'https://example.test']);
$console->call('migrate', ['--force' => true]);
$http = $app->make(Illuminate\Contracts\Http\Kernel::class);
function sitePage($http, $path) {
  $r = $http->handle(Illuminate\Http\Request::create($path));
  if ($r->getStatusCode() !== 200) throw new RuntimeException("$path returned ".$r->getStatusCode());
  return $r->getContent();
}
$html = sitePage($http, '/');
foreach (['product-preview', 'tab-overview', 'tab-attendance', 'tab-fees', 'tab-schedule', 'id="features"',
  'id="for"', 'id="pricing"', 'Let’s talk', 'href="/contact"', '/register?type=college', 'product-site.css', 'product-site.js'] as $needle) {
  if (!str_contains($html, $needle)) throw new RuntimeException("Missing landing content: $needle");
}
$register = sitePage($http, '/register?type=college');
if (!preg_match('/<option value="college"\s+selected/', $register)) throw new RuntimeException('Institution selection was not preserved');
foreach (['/js/form-validation.js?v=1', 'data-validation-summary', 'name="email"'] as $needle) {
  if (!str_contains($register, $needle)) throw new RuntimeException("Missing shared form validation: $needle");
}
$faq = sitePage($http, '/faq');
if (substr_count($faq, 'class="help-item"') !== count(config('marketing.faqs'))) throw new RuntimeException('FAQ content missing');
foreach (['help-centre.svg', 'faq.css', 'faq.js', 'data-faq-search', 'data-faq-topic="billing"'] as $needle) {
  if (!str_contains($faq, $needle)) throw new RuntimeException("Missing help centre content: $needle");
}
function visibleFaqCount($html) {
  $doc = new DOMDocument();
  @$doc->loadHTML($html);
  $xpath = new DOMXPath($doc);
  return $xpath->query('//details[@data-faq-item and not(@hidden)]')->length;
}
if (visibleFaqCount(sitePage($http, '/faq?category=billing')) !== 2) throw new RuntimeException('Topic filter failed');
if (visibleFaqCount(sitePage($http, '/faq?q=timetables')) < 1) throw new RuntimeException('Search failed');
if (visibleFaqCount(sitePage($http, '/faq?category=billing&q=timetables')) !== 0) throw new RuntimeException('Combined filter failed');
if (!preg_match('/data-faq-empty\s*>/', sitePage($http, '/faq?q=zzzzzzzz'))) throw new RuntimeException('Empty state missing');
foreach (['/' => 'https://example.test/', '/faq' => 'https://example.test/faq'] as $path => $canonical) {
  $html = sitePage($http, $path);
  if (!str_contains($html, 'rel="canonical" href="'.$canonical.'"')) throw new RuntimeException('Canonical mismatch');
  if (!preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches)) throw new RuntimeException('Missing schema');
  $schema = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
  if (($schema['@context'] ?? null) !== 'https://schema.org' || empty($schema['@graph'])) throw new RuntimeException('Invalid structured data');
}
foreach (array_keys(config('marketing.features')) as $slug) {
  $html = sitePage($http, '/features/'.$slug);
  if (!str_contains($html, 'rel="canonical" href="https://example.test/features/'.$slug.'"')) throw new RuntimeException('Feature canonical missing');
}
$xml = sitePage($http, '/sitemap.xml');
$doc = new DOMDocument();
if (!$doc->loadXML($xml) || $doc->getElementsByTagName('loc')->length !== count(\App\Support\PublicSeo::paths()))
  throw new RuntimeException('Invalid sitemap');
if (!str_contains(sitePage($http, '/robots.txt'), 'Sitemap: https://example.test/sitemap.xml')) throw new RuntimeException('Robots sitemap missing');
$private = $http->handle(Illuminate\Http\Request::create('/login'));
if (!str_contains($private->headers->get('X-Robots-Tag', ''), 'noindex')) throw new RuntimeException('Private page indexable');
$missing = $http->handle(Illuminate\Http\Request::create('/features/does-not-exist'));
if ($missing->getStatusCode() !== 404) throw new RuntimeException('Unknown feature should be 404');
echo "Public site rendering and registration links passed.\n";
