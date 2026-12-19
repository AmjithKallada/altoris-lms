<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class School extends Model {
  protected $guarded = [];
  protected $casts = ['active' => 'boolean', 'expires_on' => 'date'];
  public static function current(): ?self { return static::find(auth()->user()->school_id); }
  public function package() { return $this->belongsTo(Package::class); }
  public function students() { return $this->hasMany(Student::class); }
  public function admin() { return $this->hasOne(User::class)->where('role', 'admin')->oldest('id'); }
  public function getChannelsAttribute(): array { return array_values(array_filter(explode(',', (string) $this->notify_channels))); }
  public function getHasUpiAttribute(): bool { return (bool) ($this->upi_id || $this->upi_qr); }
  /** What this school is billed per period: a negotiated custom price wins over the package price. */
  public function billAmount(int $students): float {
    return $this->custom_price !== null ? (float) $this->custom_price : ($this->package?->bill($students) ?? 0.0);
  }
  /** upi://pay deep link; opens any UPI app on a phone and pre-fills the amount. */
  public function upiLink($amount, string $note = ''): ?string {
    if (!$this->upi_id) return null;
    return 'upi://pay?'.http_build_query(['pa' => $this->upi_id, 'pn' => $this->upi_name ?: $this->name,
      'am' => number_format($amount, 2, '.', ''), 'cu' => 'INR', 'tn' => $note], '', '&', PHP_QUERY_RFC3986);
  }
}
