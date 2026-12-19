<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class TimetableSlot extends Model {
  protected $guarded = [];
  public function assignment() { return $this->belongsTo(ClassCourseAssignment::class); }
  public function timetable() { return $this->belongsTo(WeeklyTimetable::class, 'weekly_timetable_id'); }
}
