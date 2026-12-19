<?php
namespace App\Support;

use App\Models\School;

/** Wording and defaults per institution type, so one product fits schools, colleges and tuition centres. */
class Lbl {
  const MAP = [
    'school'  => ['class' => 'Class', 'classes' => 'Classes', 'teacher' => 'Teacher', 'teachers' => 'Teachers', 'guardian' => 'Parent', 'guardians' => 'Parents', 'portal' => 'Parent portal', 'class_example' => '8-A', 'term' => 'Term', 'terms' => 'Terms', 'term_example' => 'Term 1'],
    'college' => ['class' => 'Course', 'classes' => 'Courses', 'teacher' => 'Faculty', 'teachers' => 'Faculty', 'guardian' => 'Guardian', 'guardians' => 'Guardians', 'portal' => 'Student portal', 'class_example' => 'B.Sc Computer Science – Sem 3', 'term' => 'Semester', 'terms' => 'Semesters', 'term_example' => 'Semester 3'],
    'tuition' => ['class' => 'Batch', 'classes' => 'Batches', 'teacher' => 'Tutor', 'teachers' => 'Tutors', 'guardian' => 'Parent', 'guardians' => 'Parents', 'portal' => 'Parent portal', 'class_example' => 'Maths – Evening Batch', 'term' => 'Term', 'terms' => 'Terms', 'term_example' => 'Nov 2026 / Test series'],
  ];
  private static $type;

  public static function type(): string {
    if (self::$type) return self::$type;
    $u = auth()->user();
    return self::$type = ($u && $u->school_id ? (School::find($u->school_id)->institution_type ?? 'school') : 'school');
  }
  public static function for($school, string $k): string {
    $t = $school->institution_type ?? 'school';
    return self::MAP[$t][$k] ?? self::MAP['school'][$k] ?? $k;
  }
  public static function t(string $k): string { return self::MAP[self::type()][$k] ?? self::MAP['school'][$k] ?? $k; }
  public static function defaults(string $type): array {
    return match ($type) {
      'college' => ['notify_target' => 'student', 'grade_scale' => 'grades'],
      default   => ['notify_target' => 'guardian', 'grade_scale' => 'percent'],
    };
  }
  public static function letter($p): string { return $p >= 90 ? 'A+' : ($p >= 80 ? 'A' : ($p >= 70 ? 'B+' : ($p >= 60 ? 'B' : ($p >= 50 ? 'C' : ($p >= 40 ? 'D' : 'F'))))); }
}
