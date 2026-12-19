<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WeeklyTimetable extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  protected $casts = ['week_start' => 'date', 'published_at' => 'datetime'];
  public function slots() { return $this->hasMany(TimetableSlot::class); }
}
