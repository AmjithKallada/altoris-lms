<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Course extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  protected $casts = ['active' => 'boolean'];
  public function assignments() { return $this->hasMany(ClassCourseAssignment::class); }
}
