<?php
namespace App\Http\Controllers;
use App\Models\{CompanyInvoice, CompanyPayment};
use App\Services\PlatformBilling;
use Illuminate\Http\Request;

class PlatformInvoiceController extends Controller {
  public function index(Request $r, PlatformBilling $billing) {
    $d = $r->validate(['status' => 'nullable|in:open,overdue,upcoming,paid', 'q' => 'nullable|string|max:120', 'page' => 'nullable|integer|min:1']);
    $q = CompanyInvoice::withPayments()->with('school');
    if (!empty($d['q'])) $q->whereHas('school', fn ($s) => $s->where('name', 'like', '%'.$d['q'].'%'));
    if (($d['status'] ?? '') === 'paid') $q->whereRaw('company_invoices.amount <= COALESCE(ap.total, 0)');
    if (in_array($d['status'] ?? '', ['open', 'overdue', 'upcoming'], true)) {
      $q->whereRaw('company_invoices.amount > COALESCE(ap.total, 0)');
      if ($d['status'] === 'overdue') $q->whereDate('company_invoices.due_on', '<', today());
      if ($d['status'] === 'upcoming') $q->whereBetween('company_invoices.due_on', [today()->toDateString(), today()->addDays(7)->toDateString()]);
    }
    return view('company.invoices', ['invoices' => $q->orderByDesc('company_invoices.id')->paginate(25)->withQueryString(),
      'summary' => $billing->summary()]);
  }
  public function generate(PlatformBilling $billing) {
    $n = $billing->generate();
    return redirect('/company/invoices')->with('ok', "$n new invoices generated for the current billing period.");
  }
  public function show(Request $r, int $invoice) {
    $r->validate(['q' => 'nullable|string|max:100']);
    $i = CompanyInvoice::withPayments()->with(['school', 'allocations.payment'])->findOrFail($invoice);
    $payments = CompanyPayment::where('school_id', $i->school_id)->whereNull('voided_at')->withSum('allocations', 'amount')
      ->whereRaw('company_payments.amount > COALESCE((SELECT SUM(a.amount) FROM company_payment_allocations a WHERE a.payment_id = company_payments.id), 0)')
      ->when($r->filled('q'), fn ($q) => $q->where('reference', 'like', '%'.$r->query('q').'%'))
      ->orderByDesc('paid_on')->limit(100)->get();
    return view('company.invoice', ['invoice' => $i, 'payments' => $payments]);
  }
  public function allocate(Request $r, int $invoice, PlatformBilling $billing) {
    $d = $r->validate(['payment_id' => 'required|integer|exists:company_payments,id', 'amount' => 'required|numeric|decimal:0,2|min:0.01|max:999999999999']);
    $billing->allocate(CompanyInvoice::findOrFail($invoice), CompanyPayment::findOrFail($d['payment_id']), (float) $d['amount']);
    return redirect('/company/invoices/'.$invoice)->with('ok', 'Payment allocated.');
  }
}
