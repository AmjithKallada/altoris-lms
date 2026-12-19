<?php
namespace App\Http\Controllers;

use App\Models\{CompanyActivity, CompanyPayment, CompanyTicket, Package, School, User, SalesLead};
use App\Services\InstitutionOnboarding;
use App\Services\{PlatformCache, PackageUpgrade};
use App\Models\CompanyTicketReply;
use App\Support\CompanyPermissions as Permissions;
use App\Support\FeedbackTypes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CompanyController extends Controller {
  private function can(string $permission): bool { return Permissions::allows(auth()->user(), $permission); }

  public function dashboard() {
    $data = [];
    if ($this->can('leads.view')) $data['newLeads'] = SalesLead::where('status', 'new')->count();
    if ($this->can('institutions.view')) {
      $data['institutions'] = School::count();
      $data['active'] = School::where('active', true)->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>=', today()))->count();
    }
    if ($this->can('payments.view')) {
      $data['received'] = CompanyPayment::whereNull('voided_at')->sum('amount');
      $data['month'] = CompanyPayment::whereNull('voided_at')->whereDate('paid_on', '>=', today()->startOfMonth())->sum('amount');
    }
    if ($this->can('support.view')) {
      $data['open'] = CompanyTicket::where('type', 'complaint')->whereIn('status', ['open', 'in_progress'])->count();
      $data['praises'] = CompanyTicket::where('type', 'praise')->count();
    }
    $prefixes = [];
    if ($this->can('institutions.view')) $prefixes[] = 'institution.';
    if ($this->can('payments.view')) $prefixes[] = 'payment.';
    if ($this->can('support.view')) $prefixes[] = 'ticket.';
    if (auth()->user()->role === 'superadmin') $prefixes[] = 'staff.';
    $data['activity'] = CompanyActivity::with('actor')->when($prefixes, function ($q) use ($prefixes) {
      $q->where(function ($w) use ($prefixes) { foreach ($prefixes as $prefix) $w->orWhere('action', 'like', $prefix.'%'); });
    }, fn ($q) => $q->whereRaw('1 = 0'))->latest('id')->limit(12)->get();
    return view('company.dashboard', $data);
  }

  public function schoolSearch(Request $r) {
    abort_unless($this->can('institutions.view'), 403);
    $d = $r->validate(['q' => 'nullable|string|max:120']);
    $q = trim($d['q'] ?? '');
    return response()->json(School::query()->when($q !== '', fn ($w) => $w->where('name', 'like', '%'.$q.'%'))
      ->orderBy('name')->orderBy('id')->limit(30)->get(['id', 'name']));
  }
  public function classSearch(Request $r) {
    $d = $r->validate(['school_id' => 'required|integer|exists:schools,id', 'q' => 'nullable|string|max:120']);
    return response()->json(\App\Models\Classroom::withoutGlobalScope('school')->where('school_id', $d['school_id'])
      ->when($d['q'] ?? null, fn($q, $v) => $q->where('name', 'like', '%'.$v.'%'))
      ->orderBy('name')->limit(50)->get(['id', 'name']));
  }

  public function institutions(Request $r) {
    $d = $r->validate(['q' => 'nullable|string|max:120', 'type' => 'nullable|in:school,college,tuition', 'page' => 'nullable|integer|min:1']);
    $schools = School::with('package')->when(trim($d['q'] ?? '') !== '', fn ($q) => $q->where('name', 'like', '%'.trim($d['q']).'%'))
      ->when($d['type'] ?? null, fn ($q, $type) => $q->where('institution_type', $type))
      ->orderByDesc('id')->paginate(25)->withQueryString();
    return view('company.institutions', compact('schools'));
  }
  public function createInstitution() {
    return view('company.create-institution', ['packages' => Package::orderBy('name')->get()]);
  }
  public function storeInstitution(Request $r) {
    $school = InstitutionOnboarding::create(InstitutionOnboarding::validate($r));
    return redirect($this->can('institutions.view') ? '/company/institutions' : '/company')->with('ok', $school->name.' added.');
  }

  private function pickerSchools() { return School::orderBy('name')->orderBy('id')->limit(30)->get(['id', 'name']); }

  public function payments(Request $r) {
    $d = $r->validate(['q' => 'nullable|string|max:120', 'page' => 'nullable|integer|min:1']);
    $payments = CompanyPayment::with(['school', 'recorder'])
      ->when(trim($d['q'] ?? '') !== '', function ($q) use ($d) {
        $term = '%'.trim($d['q']).'%';
        $q->where(fn ($w) => $w->where('reference', 'like', $term)->orWhereHas('school', fn ($s) => $s->where('name', 'like', $term)));
      })->orderByDesc('paid_on')->orderByDesc('id')->paginate(25)->withQueryString();
    return view('company.payments', ['payments' => $payments, 'schools' => $this->can('payments.record') ? $this->pickerSchools() : collect(),
      'total' => CompanyPayment::whereNull('voided_at')->sum('amount'), 'canRecord' => $this->can('payments.record')]);
  }
  public function recordPayment(Request $r) {
    $d = $r->validate(['school_id' => 'required|exists:schools,id', 'amount' => 'required|numeric|decimal:0,2|min:0.01|max:9999999999.99',
      'paid_on' => 'required|date|before_or_equal:today', 'method' => 'required|in:cash,upi,bank,card,cheque,other',
      'reference' => 'nullable|string|max:100|unique:company_payments,reference', 'note' => 'nullable|string|max:1000']);
    DB::transaction(function () use ($d) {
      $p = CompanyPayment::create($d + ['recorded_by' => auth()->id()]);
      CompanyActivity::log('payment.recorded', 'Recorded ₹'.number_format((float) $p->amount, 2).' for '.$p->school->name, 'payment', $p->id);
      PlatformCache::clear();
    });
    return redirect('/company/payments')->with('ok', 'Payment recorded.');
  }
  public function voidPayment(Request $r, CompanyPayment $payment) {
    $d = $r->validate(['reason' => 'required|string|max:255']);
    DB::transaction(function () use ($payment, $d) {
      $locked = CompanyPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
      if ($locked->voided_at) throw ValidationException::withMessages(['reason' => 'This payment has already been voided.']);
      $locked->update(['voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => $d['reason']]);
      CompanyActivity::log('payment.voided', 'Voided payment #'.$locked->id, 'payment', $locked->id);
      PlatformCache::clear();
    });
    return redirect('/company/payments')->with('ok', 'Payment voided and retained in the ledger.');
  }

  public function support(Request $r) {
    $d = $r->validate(['type' => ['nullable', Rule::in(array_keys(FeedbackTypes::LABELS))], 'status' => 'nullable|in:open,in_progress,resolved,unresolved', 'page' => 'nullable|integer|min:1']);
    $tickets = CompanyTicket::with(['school', 'classroom', 'creator', 'replies.author'])->when($d['type'] ?? null, fn ($q, $v) => $q->where('type', $v))
      ->when($d['status'] ?? null, fn ($q, $v) => $v === 'unresolved' ? $q->whereIn('status', ['open', 'in_progress']) : $q->where('status', $v))->orderByDesc('id')->paginate(25)->withQueryString();
    return view('company.support', ['tickets' => $tickets, 'canManage' => $this->can('support.manage'),
      'schools' => $this->can('support.manage') ? $this->pickerSchools() : collect(),
      'types' => FeedbackTypes::LABELS, 'responses' => FeedbackTypes::RESPONSES,
      'upgradePackages' => auth()->user()->isSuper() ? Package::where('active', true)->orderBy('name')->get() : collect()]);
  }
  public function createTicket(Request $r) {
    $schoolId = is_numeric($r->input('school_id')) ? (int) $r->input('school_id') : 0;
    $d = $r->validate(['school_id' => 'required|integer|exists:schools,id', 'type' => ['required', Rule::in(array_keys(FeedbackTypes::LABELS))],
      'classroom_id' => ['nullable', 'integer', Rule::exists('classrooms', 'id')->where('school_id', $schoolId)],
      'subject' => 'required|string|max:160', 'details' => 'required|string|max:5000']);
    DB::transaction(function () use ($d) {
      $t = CompanyTicket::create($d + ['created_by' => auth()->id(), 'status' => 'open']);
      CompanyActivity::log('ticket.created', ucfirst($t->type).' logged: '.$t->subject, 'ticket', $t->id);
      PlatformCache::clear();
    });
    return redirect('/company/support')->with('ok', 'Support record created.');
  }
  public function updateTicket(Request $r, CompanyTicket $ticket) {
    if ($ticket->upgrade_approved_at) return back()->withErrors(['package_id' => 'Approved upgrades are managed automatically.']);
    $d = $r->validate(['status' => 'required|in:open,in_progress,resolved']);
    DB::transaction(function () use ($ticket, $d) {
      $ticket->update($d);
      CompanyActivity::log('ticket.updated', 'Updated #'.$ticket->id.' to '.str_replace('_', ' ', $ticket->status), 'ticket', $ticket->id);
      PlatformCache::clear();
    });
    return redirect('/company/support')->with('ok', 'Status updated.');
  }

  public function approveUpgrade(Request $r, CompanyTicket $ticket, PackageUpgrade $upgrades) {
    abort_unless($r->user()->isSuper(), 403);
    $d = $r->validate(['package_id' => ['required', 'integer', Rule::exists('packages', 'id')->where('active', true)]]);
    $upgrades->approve($ticket, Package::findOrFail($d['package_id']));
    return redirect($r->input('return_to') === 'upgrades' ? '/super/upgrades' : '/company/support')
      ->with('ok', 'Upgrade approved for the next payment date.');
  }
  public function replyTicket(Request $r, CompanyTicket $ticket) {
    $d = $r->validate(['body' => 'required|string|max:5000']);
    DB::transaction(function () use ($ticket, $d) {
      $locked = CompanyTicket::whereKey($ticket->id)->lockForUpdate()->firstOrFail();
      CompanyTicketReply::create(['ticket_id' => $locked->id, 'user_id' => auth()->id(), 'body' => $d['body']]);
      if (!$locked->first_response_at) $locked->update(['first_response_at' => now()]);
      CompanyActivity::log('ticket.replied', 'Response logged for #'.$locked->id, 'ticket', $locked->id);
      PlatformCache::clear();
    });
    return redirect('/company/support')->with('ok', 'Response logged.');
  }

  public function staff(Request $r) {
    $q = $r->query('q', ''); $q = is_string($q) ? mb_substr(trim($q), 0, 120) : '';
    $department = $r->query('department', '');
    $department = is_string($department) && isset(Permissions::PRESETS[$department]) ? $department : '';
    $status = $r->query('status', '');
    $status = in_array($status, ['enabled', 'disabled'], true) ? $status : '';
    $base = User::where('role', 'company_staff');
    $totals = ['all' => (clone $base)->count(), 'enabled' => (clone $base)->where('company_enabled', true)->count(),
      'disabled' => (clone $base)->where('company_enabled', false)->count()];
    $staff = $base->when($q !== '', fn($b) => $b->where(fn($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%')))
      ->when($department !== '', fn($b) => $b->where('company_department', $department))
      ->when($status !== '', fn($b) => $b->where('company_enabled', $status === 'enabled'))
      ->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
    return view('company.staff', compact('staff', 'totals', 'q', 'department', 'status') +
      ['labels' => Permissions::LABELS, 'presets' => Permissions::PRESETS]);
  }
  public function editStaff(User $user) {
    abort_unless($user->role === 'company_staff', 404);
    return view('company.staff-edit', ['employee' => $user, 'labels' => Permissions::LABELS, 'presets' => Permissions::PRESETS]);
  }
  private function staffData(Request $r, ?User $user = null): array {
    $d = $r->validate(['name' => 'required|string|max:120',
      'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
      'password' => ($user ? 'nullable' : 'required').'|string|min:12|confirmed',
      'department' => ['required', Rule::in(array_keys(Permissions::PRESETS))],
      'permissions' => 'nullable|array', 'permissions.*' => [Rule::in(array_keys(Permissions::LABELS))],
      'enabled' => 'required|boolean']);
    $permissions = array_values(array_unique($d['permissions'] ?? []));
    foreach ([['institutions.create', 'institutions.view'], ['payments.record', 'payments.view'],
      ['support.manage', 'support.view'], ['leads.manage', 'leads.view']] as [$write, $read]) {
      if (in_array($write, $permissions, true) && !in_array($read, $permissions, true)) {
        throw ValidationException::withMessages(['permissions' => 'Write permissions require their corresponding view permissions and institution access.']);
      }
    }
    if (in_array('payments.record', $permissions, true) || in_array('support.manage', $permissions, true)) {
      if (!in_array('institutions.view', $permissions, true)) throw ValidationException::withMessages(['permissions' => 'Institution access is required to record payments or support.']);
    }
    $data = ['name' => $d['name'], 'email' => $d['email'], 'company_department' => $d['department'],
      'company_permissions' => $permissions, 'company_enabled' => (bool) $d['enabled']];
    if (!empty($d['password'])) $data['password'] = $d['password'];
    return $data;
  }
  public function createStaff(Request $r) {
    $data = $this->staffData($r);
    DB::transaction(function () use ($data) {
      $u = User::create($data + ['role' => 'company_staff', 'school_id' => null]);
      CompanyActivity::log('staff.created', 'Created employee '.$u->name, 'user', $u->id);
    });
    return redirect('/company/staff')->with('ok', 'Employee account created.');
  }
  public function updateStaff(Request $r, User $user) {
    abort_unless($user->role === 'company_staff', 404);
    $data = $this->staffData($r, $user);
    DB::transaction(function () use ($user, $data) {
      $user->update($data);
      CompanyActivity::log('staff.updated', 'Updated employee '.$user->name, 'user', $user->id);
    });
    return redirect('/company/staff')->with('ok', 'Employee account updated.');
  }
}
