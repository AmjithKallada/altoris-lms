<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Assessment extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  public function classroom() { return $this->belongsTo(Classroom::class); }
}
