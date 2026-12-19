<?php
namespace App\Http\Controllers;

use App\Models\{School, Package, CompanyTicket, CompanyActivity};
use App\Services\PlatformCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;

class SettingsController extends Controller {
  public function edit() {
    $s = School::current();
    $packages = Package::where('active', true)->when($s->package_id, fn ($q) => $q->where('id', '!=', $s->package_id))->orderBy('id')->get();
    $upgrade = CompanyTicket::where('school_id', $s->id)->where('type', 'service_enquiry')
      ->where('subject', 'like', 'Package change request: %')->latest('id')->first();
    return view('settings', compact('s', 'packages', 'upgrade'));
  }

  public function licence() {
    $s = School::current();
    abort_unless($s, 403);
    app(\App\Services\PackageUpgrade::class)->applyDue($s->id);
    $s->refresh();
    $packages = Package::where('active', true)->when($s->package_id, fn ($q) => $q->where('id', '!=', $s->package_id))->orderBy('id')->get();
    $upgrade = CompanyTicket::where('school_id', $s->id)->where('type', 'service_enquiry')
      ->where('subject', 'like', 'Package change request: %')->latest('id')->first();
    return view('licence', compact('s', 'packages', 'upgrade'));
  }

  public function requestUpgrade(Request $r) {
    $school = School::current();
    $d = $r->validate(['package_id' => ['required', 'integer', Rule::exists('packages', 'id')->where('active', true), Rule::notIn([$school->package_id])]]);
    $package = Package::findOrFail($d['package_id']);
    $subject = 'Package change request: '.$package->name;
    DB::transaction(function () use ($school, $package, $subject) {
      School::whereKey($school->id)->lockForUpdate()->firstOrFail();
      $pending = CompanyTicket::where('school_id', $school->id)->where('subject', $subject)
        ->whereIn('status', ['open', 'in_progress'])->exists();
      if ($pending) return;
      $ticket = CompanyTicket::create(['school_id' => $school->id, 'created_by' => auth()->id(),
        'requested_package_id' => $package->id,
        'type' => 'service_enquiry', 'status' => 'open', 'subject' => $subject,
        'details' => 'Requested package: '.$package->name.' (#'.$package->id.'). Current package: '.($school->package?->name ?? 'Unassigned').'.']);
      CompanyActivity::log('ticket.created', $subject, 'ticket', $ticket->id);
      PlatformCache::clear();
    });
    return redirect($r->input('return_to') === 'licence' ? '/licence' : '/settings')->with('ok', 'Package change request is with the platform team.');
  }

  public function reset() {
    $school = School::current();
    $school->update([
      'brand_color' => \App\Support\SchoolPalette::DEFAULT, 'emblem_size' => 64, 'seal_size' => 120,
      'streak_grace' => 2,
      'fee_title' => 'Tuition Fee', 'fee_amount' => null, 'fee_due_days' => 15,
      'auto_bill_students' => true, 'auto_bill_terms' => true, 'notify_channels' => 'whatsapp,sms,email',
    ] + \App\Support\Lbl::defaults($school->institution_type ?? 'school'));
    return redirect('/settings')->with('ok', 'Settings restored to defaults. Institution identity, payment details and uploaded images were kept.');
  }

  private function uri($f): string {
    $mime = strtolower($f->getClientOriginalExtension()) === 'svg' ? 'image/svg+xml' : $f->getMimeType();
    return 'data:'.$mime.';base64,'.base64_encode(file_get_contents($f->getRealPath()));
  }

  public function update(Request $r) {
    $d = $r->validate([
      'fee_title' => 'nullable|string|max:80', 'fee_amount' => 'nullable|numeric|min:0', 'fee_due_days' => 'nullable|integer|min:0|max:365',
      'channels' => 'nullable|array', 'channels.*' => 'in:whatsapp,sms,email',
      'upi_id' => ['nullable', 'regex:/^[\w.\-]{2,}@[A-Za-z]{2,}$/'], 'upi_name' => 'nullable|string|max:80',
      'qr' => 'nullable|image|max:400', 'brand_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
      'emblem' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg|max:300', 'seal' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg|max:300',
      'emblem_size' => 'nullable|integer|min:32|max:160', 'seal_size' => 'nullable|integer|min:80|max:220', 'streak_grace' => 'nullable|integer|min:0|max:5',
      'name' => 'required|max:120', 'institution_type' => 'required|in:school,college,tuition', 'notify_target' => 'required|in:guardian,student,both', 'grade_scale' => 'required|in:percent,grades',
    ], ['upi_id.regex' => 'UPI ID looks like name@bank', 'qr.max' => 'QR image must be under 400 KB']);
    $data = ['fee_title' => $d['fee_title'] ?? 'Tuition Fee', 'fee_amount' => $d['fee_amount'] ?? null, 'fee_due_days' => $d['fee_due_days'] ?? 15,
      'notify_channels' => implode(',', $d['channels'] ?? []), 'upi_id' => $d['upi_id'] ?? null, 'upi_name' => $d['upi_name'] ?? null, 'brand_color' => $d['brand_color'] ?? '#4f46e5',
      'emblem_size' => $d['emblem_size'] ?? 64, 'seal_size' => $d['seal_size'] ?? 120, 'streak_grace' => $d['streak_grace'] ?? 2,
      'name' => $d['name'], 'institution_type' => $d['institution_type'], 'notify_target' => $d['notify_target'], 'grade_scale' => $d['grade_scale']];
    $data['auto_bill_students'] = $r->boolean('auto_bill_students'); $data['auto_bill_terms'] = $r->boolean('auto_bill_terms');
    foreach (['emblem', 'seal'] as $k) {
      if ($r->boolean('remove_'.$k)) $data[$k] = null;
      if ($r->hasFile($k)) $data[$k] = $this->uri($r->file($k));
    }
    if ($r->boolean('remove_qr')) $data['upi_qr'] = null;
    if ($r->hasFile('qr')) $data['upi_qr'] = 'data:'.$r->file('qr')->getMimeType().';base64,'.base64_encode(file_get_contents($r->file('qr')->getRealPath()));
    School::current()->update($data);
    return back()->with('ok', 'Settings saved');
  }
}
