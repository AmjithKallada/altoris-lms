<?php
namespace App\Http\Controllers;

use App\Support\PublicSeo;
use Illuminate\Http\Request;

class PublicSiteController extends Controller {
  public function faq(Request $request) {
    $faqs = config('marketing.faqs');
    $categories = config('marketing.faq_categories');
    $rawQuery = $request->query('q', '');
    $query = is_string($rawQuery) ? trim(mb_substr($rawQuery, 0, 120)) : '';
    $rawCategory = $request->query('category', 'all');
    $category = is_string($rawCategory) && isset($categories[$rawCategory]) ? $rawCategory : 'all';
    $groups = [];
    $visibleCount = 0;
    foreach ($categories as $slug => $definition) {
      $items = [];
      foreach ($definition['indices'] as $index) {
        [$question, $answer] = $faqs[$index];
        $visible = ($category === 'all' || $category === $slug)
          && ($query === '' || mb_stripos($question.' '.$answer, $query) !== false);
        if ($visible) $visibleCount++;
        $items[] = compact('index', 'question', 'answer', 'visible');
      }
      $groups[$slug] = ['label' => $definition['label'], 'items' => $items,
        'visible' => in_array(true, array_column($items, 'visible'), true)];
    }
    $entities = array_map(fn ($faq) => ['@type' => 'Question', 'name' => $faq[0],
      'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq[1]]], $faqs);
    return view('public.faq', compact('faqs', 'groups', 'query', 'category', 'visibleCount') + [
      'seoTitle' => 'ALTIORA FAQs · Institution management',
      'seoDescription' => 'Find answers about ALTIORA trials, school attendance, timetables, student fees, family portals and pricing.',
      'seoPath' => '/faq', 'schema' => [
        ['@type' => 'FAQPage', '@id' => PublicSeo::url('/faq'), 'mainEntity' => $entities],
        PublicSeo::breadcrumb([['Home', '/'], ['FAQs', '/faq']]),
      ],
    ]);
  }
  public function feature(string $slug) {
    $features = config('marketing.features');
    abort_unless(isset($features[$slug]), 404);
    $feature = $features[$slug];
    return view('public.feature', compact('slug', 'features', 'feature') + [
      'seoTitle' => $feature['title'].' · ALTIORA', 'seoDescription' => $feature['description'],
      'seoPath' => '/features/'.$slug, 'schema' => [PublicSeo::website(), PublicSeo::software(),
        PublicSeo::breadcrumb([['Home', '/'], [$feature['title'], '/features/'.$slug]])],
    ]);
  }
  public function sitemap() {
    return response()->view('public.sitemap', ['paths' => PublicSeo::paths()], 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
  }
  public function robots() {
    return response("User-agent: *\nDisallow:\n\nSitemap: ".PublicSeo::url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
  }
}
