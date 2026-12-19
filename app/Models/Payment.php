<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  protected $casts = ['paid_on' => 'date'];
  public function fee() { return $this->belongsTo(Fee::class); }
  public function student() { return $this->belongsTo(Student::class)->withTrashed(); }
}
