<?php
namespace App\Http\Controllers;

use App\Models\{CompanyActivity, School, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller {
  public function login(Request $r) {
    $d = $r->validate(['email' => 'required|email', 'password' => 'required']);
    if (Auth::attempt($d, $r->boolean('remember'))) {
      $user = Auth::user();
      if ($user->role === 'company_staff' && !$user->company_enabled) {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return back()->withErrors(['email' => 'Invalid credentials'])->onlyInput('email');
      }
      $r->session()->regenerate();
      return redirect(match ($user->role) { 'superadmin' => '/super', 'company_staff' => '/company', default => '/dashboard' });
    }
    return back()->withErrors(['email' => 'Invalid credentials'])->onlyInput('email');
  }
  public function register(Request $r) {
    $d = $r->validate(['school' => 'required', 'type' => 'required|in:school,college,tuition', 'name' => 'required', 'email' => 'required|email|unique:users', 'password' => 'required|min:8|confirmed']);
    $u = DB::transaction(function () use ($d) {
      $s = School::create(['name' => $d['school'], 'package_id' => \App\Models\Package::where('name', 'Trial')->value('id'), 'expires_on' => today()->addDays(14), 'institution_type' => $d['type']] + \App\Support\Lbl::defaults($d['type']));
      CompanyActivity::log('institution.registered', 'Registered '.$s->name, 'school', $s->id);
      return User::create(['school_id' => $s->id, 'role' => 'admin', 'name' => $d['name'], 'email' => $d['email'], 'password' => $d['password']]);
    });
    \App\Services\PlatformCache::clear();
    Auth::login($u);
    $r->session()->regenerate();
    return redirect('/dashboard');
  }
  public function logout(Request $r) {
    Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
    return redirect('/login');
  }
}
