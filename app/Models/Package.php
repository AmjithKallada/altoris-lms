<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Package extends Model {
  protected $guarded = [];
  protected $casts = ['active' => 'boolean'];
  public function schools() { return $this->hasMany(School::class); }
  private static function f($n): string { return '₹'.rtrim(rtrim(number_format((float) $n, 2), '0'), '.'); }
  /** Amount a school with $students students pays per billing period. */
  public function bill(int $students): float {
    return $this->pricing === 'flat' ? (float) $this->price : max((float) $this->min_price, (float) $this->price * $students);
  }
  public function summary(): string {
    $per = $this->period === 'yearly' ? 'year' : 'month';
    if ($this->pricing === 'flat') return self::f($this->price)." / $per";
    return self::f($this->price)." / student / $per".($this->min_price > 0 ? ' (min '.self::f($this->min_price).')' : '');
  }
}
