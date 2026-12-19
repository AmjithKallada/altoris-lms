<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SearchIndexing {
  public function handle(Request $request, Closure $next) {
    $response = $next($request);
    if (!$request->routeIs('public.home', 'public.faq', 'public.feature', 'public.sitemap', 'public.robots') || $response->getStatusCode() !== 200) {
      $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
    }
    return $response;
  }
}
