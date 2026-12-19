<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Note extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  protected $casts = ['due_date' => 'date'];
  public function term() { return $this->belongsTo(Term::class); }
  public function student() { return $this->belongsTo(Student::class); }
}
