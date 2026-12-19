<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CompanyPaymentAllocation extends Model {
  protected $guarded = [];
  public function payment() { return $this->belongsTo(CompanyPayment::class, 'payment_id'); }
  public function invoice() { return $this->belongsTo(CompanyInvoice::class, 'invoice_id'); }
}
