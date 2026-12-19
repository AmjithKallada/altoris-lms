<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClassCourseAssignment extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  protected $casts = ['active' => 'boolean'];
  public function course() { return $this->belongsTo(Course::class); }
  public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }
  public function classroom() { return $this->belongsTo(Classroom::class); }
  public function slots() { return $this->hasMany(TimetableSlot::class, 'assignment_id'); }
}
