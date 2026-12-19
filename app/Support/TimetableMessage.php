<?php
namespace App\Support;

use App\Models\{Classroom, WeeklyTimetable};
use Carbon\Carbon;

class TimetableMessage {
  public static function text(Classroom $classroom, WeeklyTimetable $schedule): string {
    $week = $schedule->week_start;
    $lines = ['Weekly timetable · '.$classroom->name, $week->format('d M Y').' – '.$week->copy()->addDays(6)->format('d M Y')];
    $slots = $schedule->slots->sortBy('starts_at')->groupBy('day');
    foreach (range(1, 7) as $day) {
      $periods = $slots->get($day);
      if (!$periods || $periods->isEmpty()) continue;
      $lines[] = ''; $lines[] = $week->copy()->addDays($day - 1)->format('l, d M');
      foreach ($periods as $slot) {
        $course = $slot->assignment?->course?->name ?? 'Subject';
        $teacher = $slot->assignment?->teacher?->name;
        $start = Carbon::createFromFormat('H:i', substr($slot->starts_at, 0, 5))->format('g:i A');
        $end = Carbon::createFromFormat('H:i', substr($slot->ends_at, 0, 5))->format('g:i A');
        $lines[] = $start.'–'.$end.' · '.$course.($teacher ? ' · '.$teacher : '');
      }
    }
    return implode("\n", $lines);
  }
}
