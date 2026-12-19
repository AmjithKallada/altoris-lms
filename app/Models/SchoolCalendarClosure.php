<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolCalendarClosure extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  protected $casts = ['date' => 'date'];
}
