<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model {
  use BelongsToSchool, SoftDeletes;
  protected $guarded = [];
  public function classroom() { return $this->belongsTo(Classroom::class); }
  public function fees() { return $this->hasMany(Fee::class); }
}
