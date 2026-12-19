<?php
namespace App\Services;
use App\Models\{CompanyActivity, CompanyInvoice, CompanyPayment, CompanyPaymentAllocation, School, Student};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlatformBilling {
  /** Generate the current calendar month/year only. Existing invoices are immutable snapshots. */
  public function generate(): int {
    $created = 0;
    School::where('active', true)->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>=', today()))
      ->with('package')->withCount(['students as student_count' => fn ($q) => $q->withoutGlobalScope('school')])
      ->chunkById(250, function ($schools) use (&$created) {
        $existing = CompanyInvoice::whereIn('school_id', $schools->pluck('id'))
          ->whereDate('period_end', '>=', today()->startOfYear())->get(['school_id', 'period_start', 'period_end'])->groupBy('school_id');
        $rows = [];
        foreach ($schools as $s) {
          if (!$s->package && $s->custom_price === null) continue;
          $yearly = $s->package?->period === 'yearly';
          $start = $yearly ? today()->startOfYear() : today()->startOfMonth();
          $end = $yearly ? $start->copy()->endOfYear() : $start->copy()->endOfMonth();
          if (($existing[$s->id] ?? collect())->contains(fn ($i) => $i->period_start->lte($end) && $i->period_end->gte($start))) continue;
          $amount = round($s->billAmount($s->student_count), 2);
          if ($amount <= 0 || $amount >= 1000000000000) continue;
          $rows[] = [
            'school_id' => $s->id, 'package_id' => $s->package_id, 'package_name' => $s->package?->name ?? 'Custom',
            'institution_type' => $s->institution_type ?: 'school', 'period' => $yearly ? 'yearly' : 'monthly',
            'period_start' => $start->toDateString(), 'period_end' => $end->toDateString(),
            'due_on' => today()->addDays(7)->toDateString(), 'amount' => $amount, 'created_at' => now(), 'updated_at' => now(),
          ];
        }
        foreach (array_chunk($rows, 75) as $batch) $created += DB::table('company_invoices')->insertOrIgnore($batch);
      });
    if ($created) {
      CompanyActivity::log('billing.generated', "Generated $created subscription invoices");
      PlatformCache::clear();
    }
    return $created;
  }

  public function allocate(CompanyInvoice $invoice, CompanyPayment $payment, float $amount): void {
    DB::transaction(function () use ($invoice, $payment, $amount) {
      $p = CompanyPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
      $i = CompanyInvoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
      if ($p->voided_at || $p->school_id != $i->school_id || $amount <= 0)
        throw ValidationException::withMessages(['amount' => 'Choose a valid payment for this institution.']);
      $used = CompanyPaymentAllocation::where('payment_id', $p->id)->sum('amount');
      $paid = DB::table('company_payment_allocations as a')->join('company_payments as p', 'p.id', '=', 'a.payment_id')
        ->whereNull('p.voided_at')->where('a.invoice_id', $i->id)->sum('a.amount');
      if (round($amount * 100) > round(((float) $p->amount - $used) * 100) ||
          round($amount * 100) > round(((float) $i->amount - $paid) * 100))
        throw ValidationException::withMessages(['amount' => 'Amount exceeds the available payment or invoice balance.']);
      $a = CompanyPaymentAllocation::firstOrNew(['invoice_id' => $i->id, 'payment_id' => $p->id]);
      $a->amount = round((float) $a->amount + $amount, 2);
      $a->allocated_by = auth()->id(); $a->save();
      CompanyActivity::log('payment.allocated', "Allocated ₹".number_format($amount, 2)." to invoice #$i->id", 'invoice', $i->id);
    });
    PlatformCache::clear();
  }

  public function summary(): array {
    $row = DB::query()->fromSub(CompanyInvoice::withPayments()->toBase(), 'i')
      ->selectRaw('COALESCE(SUM(CASE WHEN amount > paid_total THEN 1 ELSE 0 END), 0) as open_count,
        COALESCE(SUM(CASE WHEN amount > paid_total AND date(due_on) < ? THEN 1 ELSE 0 END), 0) as overdue_count,
        COALESCE(SUM(CASE WHEN amount > paid_total AND date(due_on) >= ? AND date(due_on) <= ? THEN 1 ELSE 0 END), 0) as upcoming_count,
        COALESCE(SUM(CASE WHEN amount > paid_total THEN amount - paid_total ELSE 0 END), 0) as outstanding,
        COALESCE(SUM(CASE WHEN amount > paid_total AND date(due_on) < ? THEN amount - paid_total ELSE 0 END), 0) as overdue_amount',
        [today()->toDateString(), today()->toDateString(), today()->addDays(7)->toDateString(), today()->toDateString()])->first();
    return ['open' => (int) $row->open_count, 'overdue' => (int) $row->overdue_count, 'upcoming' => (int) $row->upcoming_count,
      'outstanding' => (float) $row->outstanding, 'overdueAmount' => (float) $row->overdue_amount];
  }
}
