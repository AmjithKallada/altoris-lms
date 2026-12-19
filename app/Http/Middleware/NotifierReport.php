<?php
namespace App\Http\Middleware;

use App\Services\Notifier;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Adds a "warn" explanation to JSON responses when a message could not be delivered. */
class NotifierReport {
  public function handle(Request $r, Closure $next) {
    $res = $next($r);
    if ($res instanceof JsonResponse && ($w = Notifier::problems())) {
      $d = $res->getData(true);
      if (is_array($d) && isset($d['msg'])) { $d['warn'] = $w; $res->setData($d); }
    }
    return $res;
  }
}
