<?php
namespace App\Services;

use App\Models\{Attendance, Classroom, Note, WeeklyTimetable};
use Carbon\Carbon;
use App\Support\TimetableMessage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class WorkspaceAssistant {
  public const DRAFTS = [
    'attendance' => 'Attendance reminder',
    'homework' => 'Homework reminder',
    'timetable' => 'Weekly timetable notice',
    'announcement' => 'Class announcement',
  ];
  public function suggestions($classes): array {
    $ids = $classes->pluck('id');
    if ($ids->isEmpty()) return [];
    $next = now()->startOfWeek(Carbon::MONDAY)->addWeek()->toDateString();
    $planned = WeeklyTimetable::whereIn('classroom_id', $ids)->whereDate('week_start', $next)
      ->where('status', 'published')->pluck('classroom_id');
    $marked = Attendance::whereIn('classroom_id', $ids)->whereDate('date', today())
      ->distinct()->pluck('classroom_id');
    $due = Note::whereIn('classroom_id', $ids)->where('type', 'homework')
      ->whereBetween('due_date', [today(), today()->addDays(3)])->selectRaw('classroom_id, count(*) as total')
      ->groupBy('classroom_id')->pluck('total', 'classroom_id');
    $withStudents = Classroom::whereIn('id', $ids)->has('students')->pluck('id');
    $items = [];
    foreach ($classes as $class) {
      if ($withStudents->contains($class->id) && !$marked->contains($class->id))
        $items[] = ['title' => 'Review today’s attendance', 'detail' => $class->name.' has no attendance recorded today.', 'url' => '/classes/'.$class->id.'#attendance', 'label' => 'Open attendance'];
      if (!$planned->contains($class->id))
        $items[] = ['title' => 'Prepare next week’s timetable', 'detail' => $class->name.' has no published timetable for next week.', 'url' => '/classes/'.$class->id.'?week='.$next.'#timetable', 'label' => 'Open timetable'];
      if ($due->get($class->id, 0) > 0)
        $items[] = ['title' => 'Review upcoming homework', 'detail' => $class->name.' has '.$due[$class->id].' homework item(s) due in the next three days.', 'url' => '/classes/'.$class->id.'#notes', 'label' => 'Open notes'];
    }
    return $items;
  }
  public function configured(): bool { return (bool) config('assistant.api_key'); }
  public function classDrafts(Classroom $classroom): array {
    $week = now()->startOfWeek(Carbon::MONDAY);
    $schedule = $classroom->timetables()->where('status', 'published')
      ->whereIn('week_start', [$week->toDateString(), $week->copy()->addWeek()->toDateString()])
      ->orderByDesc('week_start')->with(['slots.assignment.course', 'slots.assignment.teacher'])->first();
    $homework = Note::where('classroom_id', $classroom->id)->whereNull('student_id')->where('type', 'homework')
      ->whereBetween('due_date', [today(), today()->addDays(3)])->orderBy('due_date')->limit(10)->get();
    $drafts = [];
    if ($schedule) $drafts['timetable'] = "Dear Parent/Guardian,\n\nPlease find the published schedule below.\n\n".TimetableMessage::text($classroom, $schedule);
    if ($homework->isNotEmpty()) {
      $lines = $homework->map(fn($note) => '• '.$note->title.' · due '.$note->due_date->format('d M Y'))->implode("\n");
      $drafts['homework'] = "Dear Parent/Guardian,\n\nPlease remind your child about the following upcoming homework for ".$classroom->name.".\n\n".$lines."\n\nThank you for your support.";
    }
    return $drafts;
  }
  public function template(string $type, string $context): string {
    $text = match ($type) {
      'attendance' => 'Dear Parent/Guardian, please review the attendance information shared by the class team. If you have any questions, please contact the school office.',
      'homework' => 'Dear Parent/Guardian, please remind your child to review the upcoming homework and complete it by the due date. Thank you for your support.',
      'timetable' => 'Dear Parent/Guardian, the weekly timetable is ready. Please review the schedule shared by the class team. Thank you.',
      default => 'Dear Parent/Guardian, we have an update to share with you. Please review the details below. Thank you for your support.',
    };
    return $text.($context !== '' ? "\n\n".$context : '');
  }
  public function generate(string $type, string $context): string {
    if (!$this->configured()) throw new RuntimeException('AI drafting is not configured.');
    $response = Http::withToken(config('assistant.api_key'))->acceptJson()->timeout(25)->post('https://api.openai.com/v1/responses', [
      'model' => config('assistant.model'), 'store' => false, 'max_output_tokens' => 500,
      'instructions' => 'Draft a concise, professional school communication for parents or guardians. Use only the supplied facts. Do not invent dates, marks, policies or names. Return only the message for review.',
      'input' => 'Message type: '.self::DRAFTS[$type]."\nStaff notes: ".$context,
    ]);
    if (!$response->successful()) throw new RuntimeException('AI drafting is temporarily unavailable. Try a local template.');
    $text = [];
    foreach ($response->json('output', []) as $item) {
      foreach ($item['content'] ?? [] as $part)
        if (($part['type'] ?? '') === 'output_text' && is_string($part['text'] ?? null)) $text[] = $part['text'];
    }
    if (!$text) throw new RuntimeException('The AI service returned no draft. Try a local template.');
    return implode("\n", $text);
  }
}
