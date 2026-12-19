<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Term extends Model {
  use BelongsToSchool;
  protected $guarded = [];
  protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];
}
