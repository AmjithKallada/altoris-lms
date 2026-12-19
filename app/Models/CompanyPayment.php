<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class CompanyPayment extends Model {
  protected $guarded = [];
  protected $casts = ['amount' => 'decimal:2', 'paid_on' => 'date', 'voided_at' => 'datetime'];
  public function school() { return $this->belongsTo(School::class); }
  public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
  public function allocations() { return $this->hasMany(CompanyPaymentAllocation::class, 'payment_id'); }
}
