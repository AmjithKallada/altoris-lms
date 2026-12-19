<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;

class SchoolWorkspace {
  public function handle(Request $request, Closure $next) {
    if ($request->user()?->role === 'company_staff') {
      if ($request->is('dashboard')) return redirect('/company');
      abort(403);
    }
    return $next($request);
  }
}
