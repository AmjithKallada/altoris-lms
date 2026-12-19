<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model {
  protected $guarded = [];
  protected $casts = ['pinned' => 'boolean', 'expires_on' => 'date'];
  public function school() { return $this->belongsTo(School::class); }
  public function user() { return $this->belongsTo(User::class); }
  public function reads() { return $this->hasMany(AnnouncementRead::class); }
  public function scopeActive($q) { return $q->where(fn($w) => $w->whereNull('expires_on')->orWhere('expires_on', '>=', today())); }
}
