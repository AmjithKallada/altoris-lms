<?php
namespace App\Support;

class PublicSeo {
  public static function url(string $path = '/'): string {
    return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
  }
  public static function paths(): array {
    return array_merge(['/', '/faq', '/about', '/contact'], array_map(fn ($slug) => '/features/'.$slug, array_keys(config('marketing.features'))));
  }
  public static function website(): array {
    return ['@type' => 'WebSite', '@id' => self::url('/#website'), 'url' => self::url(), 'name' => 'ALTIORA', 'inLanguage' => 'en'];
  }
  public static function software(): array {
    return ['@type' => 'SoftwareApplication', '@id' => self::url('/#software'), 'name' => 'ALTIORA',
      'url' => self::url(), 'applicationCategory' => 'EducationalApplication', 'operatingSystem' => 'Web',
      'description' => 'Institution management software for attendance, academics, fees and family communication.'];
  }
  public static function breadcrumb(array $items): array {
    $elements = [];
    foreach ($items as $index => [$name, $path]) {
      $elements[] = ['@type' => 'ListItem', 'position' => $index + 1, 'name' => $name, 'item' => self::url($path)];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $elements];
  }
}
