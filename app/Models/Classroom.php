<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  public function students() { return $this->hasMany(Student::class); }
  public function terms() { return $this->hasMany(Term::class); }
  public function notes() { return $this->hasMany(Note::class); }
  public function assessments() { return $this->hasMany(Assessment::class); }
  public function teacher() { return $this->belongsTo(User::class, 'teacher_id'); }
  public function assignments() { return $this->hasMany(ClassCourseAssignment::class); }
  public function timetables() { return $this->hasMany(WeeklyTimetable::class); }
  public function scopeVisibleTo($query, User $user) {
    return $query->when($user->role === 'teacher', fn ($q) => $q->where(fn ($w) => $w
      ->where('teacher_id', $user->id)->orWhereHas('assignments', fn ($a) => $a->where('teacher_id', $user->id)->where('active', true))));
  }
  public function authorizeView(): static {
    abort_unless(static::visibleTo(auth()->user())->whereKey($this->id)->exists(), 403);
    return $this;
  }
  /** Teachers may only touch their own classes. */
  public function authorizeAccess(): static {
    $u = auth()->user();
    abort_if($u->role === 'teacher' && $this->teacher_id != $u->id, 403);
    return $this;
  }
}
