<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CompanyInvoice extends Model {
  protected $guarded = [];
  protected $casts = ['period_start' => 'date', 'period_end' => 'date', 'due_on' => 'date', 'amount' => 'decimal:2'];
  public function school() { return $this->belongsTo(School::class); }
  public function allocations() { return $this->hasMany(CompanyPaymentAllocation::class, 'invoice_id'); }
  public function scopeWithPayments($q) {
    $paid = DB::table('company_payment_allocations as a')->join('company_payments as p', 'p.id', '=', 'a.payment_id')
      ->whereNull('p.voided_at')->selectRaw('a.invoice_id, SUM(a.amount) as total')->groupBy('a.invoice_id');
    return $q->leftJoinSub($paid, 'ap', 'ap.invoice_id', '=', 'company_invoices.id')
      ->select('company_invoices.*')->selectRaw('COALESCE(ap.total, 0) as paid_total');
  }
  public function getBalanceAttribute(): float { return max(0, round((float) $this->amount - (float) ($this->paid_total ?? 0), 2)); }
  public function getStatusAttribute(): string {
    return $this->balance <= 0 ? 'paid' : ($this->due_on->lt(today()) ? 'overdue' : 'open');
  }
}
