<?php
namespace App\Http\Controllers;

use App\Models\{CompanyPayment, CompanyTicket, Package, School, Student, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\InstitutionOnboarding;
use App\Services\PlatformAnalytics;
use App\Services\{PlatformBilling, PlatformCache, PlatformInsights};
use Illuminate\Support\Facades\Cache;

class SuperController extends Controller {
  private function schoolList() {
    return School::query()->with(['package', 'admin'])->withCount([
      'students as student_count' => fn ($q) => $q->withoutGlobalScope('school'),
    ]);
  }

  public function index() {
    $raw = request()->query('months', 6);
    $months = is_numeric($raw) && in_array((int) $raw, [3, 6, 12], true) ? (int) $raw : 6;
    $data = Cache::remember('platform.dashboard.v2.'.$months, 120, fn () => $this->dashboardData($months));
    $upgradeCount = $this->upgradeRequests()->whereIn('status', ['open', 'in_progress'])->count();
    return view('super.index', $data + compact('upgradeCount'));
  }

  private function upgradeRequests() {
    return CompanyTicket::where('type', 'service_enquiry')->where('subject', 'like', 'Package change request: %');
  }

  public function upgrades(Request $r) {
    $r->validate(['status' => 'nullable|in:pending,all,resolved', 'page' => 'nullable|integer|min:1']);
    $status = $r->query('status', 'pending');
    $requests = $this->upgradeRequests()->with(['school', 'requestedPackage'])
      ->when($status === 'pending', fn ($q) => $q->whereIn('status', ['open', 'in_progress']))
      ->when($status === 'resolved', fn ($q) => $q->where('status', 'resolved'))
      ->latest('id')->paginate(25)->withQueryString();
    $packages = Package::where('active', true)->orderBy('name')->get();
    return view('super.upgrades', compact('requests', 'packages', 'status'));
  }
  private function dashboardData(int $months): array {
    $counts = Student::withoutGlobalScope('school')->selectRaw('school_id, count(*) as total')->groupBy('school_id');
    $mrr = DB::table('schools as s')
      ->leftJoin('packages as p', 'p.id', '=', 's.package_id')
      ->leftJoinSub($counts, 'st', 'st.school_id', '=', 's.id')
      ->where('s.active', true)->where(fn ($q) => $q->whereNull('s.expires_on')->orWhereDate('s.expires_on', '>=', today()))
      ->selectRaw("COALESCE(SUM((CASE
        WHEN s.custom_price IS NOT NULL THEN s.custom_price
        WHEN p.pricing = 'per_student' THEN CASE
          WHEN COALESCE(p.price, 0) * COALESCE(st.total, 0) > COALESCE(p.min_price, 0)
          THEN COALESCE(p.price, 0) * COALESCE(st.total, 0) ELSE COALESCE(p.min_price, 0) END
        ELSE COALESCE(p.price, 0) END) / (CASE WHEN p.period = 'yearly' THEN 12.0 ELSE 1 END)), 0) as total")
      ->value('total');
    $total = School::count();
    $suspended = School::where('active', false)->count();
    $expired = School::where('active', true)->whereDate('expires_on', '<', today())->count();
    $renewals = School::where('active', true)->whereBetween('expires_on', [today()->toDateString(), today()->addDays(30)->toDateString()]);
    return [
      'total' => $total, 'suspended' => $suspended, 'expired' => $expired,
      'active' => $total - $suspended - $expired, 'mrr' => $mrr,
      'studentTotal' => Student::withoutGlobalScope('school')->count(),
      'paymentsReceived' => CompanyPayment::whereNull('voided_at')->sum('amount'),
      'paymentsThisMonth' => CompanyPayment::whereNull('voided_at')->whereDate('paid_on', '>=', today()->startOfMonth())->sum('amount'),
      'analytics' => app(PlatformAnalytics::class)->overview($months),
      'billing' => app(PlatformBilling::class)->summary(),
      'insights' => app(PlatformInsights::class)->overview(),
      'renewalCount' => (clone $renewals)->count(),
      'renewals' => $renewals->orderBy('expires_on')->limit(8)->get(['id', 'name', 'expires_on']),
      'recent' => $this->schoolList()->orderByDesc('id')->limit(8)->get(),
    ];
  }

  public function schools(Request $r) {
    $filters = $r->validate([
      'q' => 'nullable|string|max:120', 'status' => 'nullable|in:active,suspended,expired,renewing',
      'type' => 'nullable|in:school,college,tuition', 'package' => 'nullable|integer|min:1',
      'sort' => 'nullable|in:newest,name', 'page' => 'nullable|integer|min:1',
    ]);
    $query = $this->schoolList();
    $q = trim($filters['q'] ?? '');
    if ($q !== '') {
      $query->where(function ($w) use ($q) {
        $w->where('name', 'like', "%{$q}%")->orWhereHas('admin', fn ($a) => $a->where('email', 'like', "%{$q}%"));
      });
    }
    if (!empty($filters['type'])) $query->where('institution_type', $filters['type']);
    if (!empty($filters['package'])) $query->where('package_id', $filters['package']);
    switch ($filters['status'] ?? '') {
      case 'suspended': $query->where('active', false); break;
      case 'expired': $query->where('active', true)->whereDate('expires_on', '<', today()); break;
      case 'active': $query->where('active', true)->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>=', today())); break;
      case 'renewing': $query->where('active', true)->whereBetween('expires_on', [today()->toDateString(), today()->addDays(30)->toDateString()]); break;
    }
    if (($filters['sort'] ?? '') === 'name') $query->orderBy('name')->orderBy('id');
    else $query->orderByDesc('id');
    return view('super.schools', [
      'schools' => $query->paginate(25)->appends($r->except('page')),
      'packages' => Package::orderBy('name')->get(),
    ]);
  }

  public function store(Request $r) {
    $s = InstitutionOnboarding::create(InstitutionOnboarding::validate($r));
    return response()->json(['msg' => "School “{$s->name}” created"]);
  }

  public function update(Request $r, School $school) {
    $r->validate(['package_id' => 'nullable|exists:packages,id', 'custom_price' => 'nullable|numeric|min:0', 'expires_on' => 'nullable|date', 'active' => 'nullable|boolean']);
    $data = [];
    if ($r->has('active')) $data['active'] = $r->boolean('active');
    if ($r->has('package_id')) {
      $data['package_id'] = $r->input('package_id') ?: null;
      $data['custom_price'] = $r->input('custom_price');
      $data['expires_on'] = $r->input('expires_on') ?: null;
    }
    $school->update($data);
    PlatformCache::clear();
    return response()->json(['msg' => 'Saved']);
  }

  // ---- Packages ----
  public function packages() { return view('super.packages', ['packages' => Package::withCount('schools')->orderBy('id')->get()]); }

  private function pkg(Request $r): array {
    $d = $r->validate(['name' => 'required|max:60', 'description' => 'nullable|max:200', 'pricing' => 'required|in:flat,per_student,custom',
      'price' => 'nullable|numeric|min:0|required_unless:pricing,custom',
      'min_price' => 'nullable|numeric|min:0', 'period' => 'required|in:monthly,yearly', 'student_limit' => 'nullable|integer|min:1']);
    if ($d['pricing'] === 'custom') { $d['price'] = 0; $d['min_price'] = null; }
    return $d + ['active' => $r->boolean('active')];
  }
  public function createPackage(Request $r) { Package::create($this->pkg($r)); PlatformCache::clear(); return response()->json(['msg' => 'Package created']); }
  public function updatePackage(Request $r, Package $package) { $package->update($this->pkg($r)); PlatformCache::clear(); return response()->json(['msg' => 'Package updated']); }
  public function deletePackage(Package $package) {
    if ($package->schools()->exists()) return response()->json(['message' => 'Schools are using this package. Hide it instead of deleting.'], 422);
    $package->delete();
    PlatformCache::clear();
    return response()->json(['msg' => 'Package deleted']);
  }

  /** "Login as" the school's admin, to give support. */
  public function enter(School $school) {
    $admin = User::where('school_id', $school->id)->where('role', 'admin')->first();
    abort_unless($admin, 404, 'This school has no admin user');
    session(['impersonator' => auth()->id()]);
    Auth::login($admin);
    return redirect('/dashboard');
  }

  public function stop() {
    $id = session()->pull('impersonator');
    abort_unless($id, 403);
    Auth::loginUsingId($id);
    return redirect('/super');
  }
}
