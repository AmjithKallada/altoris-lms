<?php
namespace App\Services;

class Streak {
  /**
   * Attendance streak = consecutive ON-TIME days (status "present"), counting back from the newest record.
   * - "late" and "absent" are slips. Up to $grace slips per calendar month are forgiven (they don't add to the
   *   streak, but they don't break it). One slip more than that in a month ends the streak.
   * - "leave" is neutral: it neither adds nor breaks.
   * $rows must be ordered newest -> oldest.
   */
  public static function calc($rows, int $grace = 2): int {
    $n = 0; $slips = [];
    foreach ($rows as $a) {
      if ($a->status === 'present') { $n++; continue; }
      if ($a->status === 'leave') continue;
      $k = $a->date->format('Y-m');
      if (($slips[$k] ?? 0) >= $grace) break;
      $slips[$k] = ($slips[$k] ?? 0) + 1;
    }
    return $n;
  }
}
