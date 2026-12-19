<?php
namespace App\Support;

use App\Models\{Announcement, School};

/** Who sees which announcement. */
class Ann {
  /** For logged-in staff: their school's notices + platform notices for their institution type, matching their role. */
  public static function forStaff($u) {
    if ($u->role === 'superadmin' || !$u->school_id) return Announcement::whereRaw('1 = 0');
    $type = School::find($u->school_id)->institution_type ?? 'school';
    return Announcement::active()
      ->where(fn($q) => $q->where('school_id', $u->school_id)
        ->orWhere(fn($w) => $w->whereNull('school_id')->where(fn($t) => $t->whereNull('institution_type')->orWhere('institution_type', $type))))
      ->where(function ($q) use ($u) { $q->whereIn('audience', ['staff', 'everyone']); if ($u->role === 'admin') $q->orWhere('audience', 'admins'); })
      ->orderByDesc('pinned')->latest();
  }
  public static function unread($u) { return self::forStaff($u)->whereDoesntHave('reads', fn($q) => $q->where('user_id', $u->id)); }
  public static function unreadCount($u): int { return $u->role === 'superadmin' ? 0 : self::unread($u)->count(); }
  /** For the public parent / student portal. */
  public static function forPortal($school) {
    return Announcement::active()->whereIn('audience', ['students', 'everyone'])
      ->where(fn($q) => $q->where('school_id', $school->id)
        ->orWhere(fn($w) => $w->whereNull('school_id')->where(fn($t) => $t->whereNull('institution_type')->orWhere('institution_type', $school->institution_type))))
      ->orderByDesc('pinned')->latest();
  }
}
