<?php
namespace App\Http\Middleware;

use App\Models\School;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Blocks users of suspended / expired schools (super admin and impersonation are exempt). */
class SchoolActive {
  public function handle(Request $r, Closure $next) {
    $u = $r->user();
    if ($u && $u->role !== 'superadmin' && $u->school_id && !session('impersonator')) {
      app(\App\Services\PackageUpgrade::class)->applyDue($u->school_id);
      $s = School::find($u->school_id);
      if ($s && $s->active && $s->expires_on && $s->expires_on->lt(today()) && $u->role === 'admin') {
        return redirect('/licence');
      }
      if (!$s || !$s->active || ($s->expires_on && $s->expires_on->lt(today()))) {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect('/login')->withErrors(['email' => 'This school account is suspended or expired. Please contact support.']);
      }
    }
    return $next($r);
  }
}
