<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Fee extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  protected $casts = ['due_date' => 'date'];
  public function student() { return $this->belongsTo(Student::class)->withTrashed(); }
  public function term() { return $this->belongsTo(Term::class); }
  public function classroom() { return $this->belongsTo(Classroom::class); }
  public function payments() { return $this->hasMany(Payment::class); }
  public function getPaidAttribute() {
    if (array_key_exists('payments_sum_amount', $this->attributes)) return (float) $this->attributes['payments_sum_amount'];
    return (float) $this->payments->sum('amount');
  }
  public function getBalanceAttribute() { return max(0, (float) $this->amount - $this->paid); }
  public function getStatusAttribute() {
    if ($this->balance <= 0) return 'paid';
    if ($this->due_date->lt(today())) return 'overdue';
    return $this->paid > 0 ? 'partial' : 'pending';
  }
}
