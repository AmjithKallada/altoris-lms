<?php
namespace App\Services;

use App\Models\{Classroom, Fee, School, Student, Term};

/** One place that decides what a student owes: the class fee, else the school's default term fee. */
class Billing {
  /** The term running today for a class (else its latest term, else null). */
  public static function termFor(Classroom $c, $terms = null): ?Term {
    $ts = $terms ?? $c->terms()->orderBy('starts_on')->orderBy('id')->get();
    return $ts->first(fn($t) => $t->starts_on && $t->starts_on->lte(today()) && (!$t->ends_on || $t->ends_on->gte(today()))) ?? $ts->last();
  }
  public static function amount(Classroom $c, School $s): float { return (float) ($c->fee_amount ?: $s->fee_amount); }
  /** "{term} Tuition Fee" -> "Term 1 Tuition Fee"; without the placeholder the term name is appended. */
  public static function title(School $s, ?Term $t): string {
    $base = trim($s->fee_title ?: 'Fee');
    if (!$t) return trim(str_replace('{term}', '', $base)) ?: 'Fee';
    return str_contains($base, '{term}') ? str_replace('{term}', $t->name, $base) : $base.' – '.$t->name;
  }
  /** Create the student's fee for the term unless it exists or no amount is configured. Returns the new Fee or null. */
  public static function bill(Student $st, ?Term $t = null, ?string $title = null, $due = null): ?Fee {
    $s = School::find($st->school_id);
    $c = Classroom::withoutGlobalScope('school')->find($st->classroom_id);
    if (!$s || !$c || self::amount($c, $s) <= 0) return null;
    $title = $title ?: self::title($s, $t);
    $exists = Fee::where('student_id', $st->id)->where(fn($q) => $t ? $q->where('term_id', $t->id) : $q->whereNull('term_id')->where('title', $title))->exists();
    if ($exists) return null;
    $from = $t && $t->starts_on && $t->starts_on->gt(today()) ? $t->starts_on->copy() : today();
    return Fee::create(['school_id' => $st->school_id, 'classroom_id' => $st->classroom_id, 'student_id' => $st->id, 'term_id' => $t?->id,
      'title' => $title, 'amount' => self::amount($c, $s), 'due_date' => $due ?: $from->addDays((int) $s->fee_due_days)]);
  }
}
