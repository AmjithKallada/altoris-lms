<?php
namespace App\Services;
use Illuminate\Support\Facades\Cache;
class PlatformCache {
  public static function clear(): void {
    foreach ([3, 6, 12] as $months) Cache::forget('platform.dashboard.v2.'.$months);
  }
}
