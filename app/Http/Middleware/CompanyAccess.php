<?php
namespace App\Http\Middleware;
use App\Support\CompanyPermissions;
use Closure;
use Illuminate\Http\Request;

class CompanyAccess {
  public function handle(Request $request, Closure $next, ?string $permission = null) {
    $user = $request->user();
    abort_unless($user && CompanyPermissions::access($user), 403);
    if ($permission) abort_unless(CompanyPermissions::allows($user, $permission), 403);
    return $next($request);
  }
}
