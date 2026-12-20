<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Package extends Model {
  protected $guarded = [];
  protected $casts = ['active' => 'boolean'];
  public function schools() { return $this->hasMany(School::class); }
  private static function f($n): string { return '₹'.rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); }
  public function isCustom(): bool { return $this->pricing === 'custom'; }
  /** Amount a school with $students students pays per billing period. Custom quotes are stored on the school. */
  public function bill(int $students): float {
    if ($this->isCustom()) return 0.0;
    return $this->pricing === 'flat' ? (float) $this->price : max((float) $this->min_price, (float) $this->price * $students);
  }
  public function summary(): string {
    if ($this->isCustom()) return 'Custom quote';
    $per = $this->period === 'yearly' ? 'year' : 'month';
    if ($this->pricing === 'flat') return self::f($this->price)." / $per";
    return self::f($this->price)." / student / $per".($this->min_price > 0 ? ' (min '.self::f($this->min_price).')' : '');
  }
  public function kindLabel(): string {
    return match ($this->pricing) {
      'per_student' => 'Per student',
      'custom' => 'Custom quote',
      default => 'Flat price',
    };
  }
}
