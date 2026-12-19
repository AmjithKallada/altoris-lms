<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Kudo extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  public function student() { return $this->belongsTo(Student::class)->withTrashed(); }
}
