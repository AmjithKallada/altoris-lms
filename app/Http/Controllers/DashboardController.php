<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, Classroom, Fee, Kudo, Note, Payment, Student, WeeklyTimetable};
use App\Services\DashboardAnalytics;

class DashboardController extends Controller {
  public function __invoke() {
    $u = auth()->user();
    if ($u->role === 'superadmin') return redirect('/super');
    if ($u->role === 'teacher') {
      $ids = Classroom::visibleTo($u)->pluck('id');
      return $ids->count() === 1 ? redirect('/classes/'.$ids->first().'#stream') : redirect('/classes');
    }
    $classes = Classroom::visibleTo($u)->withCount('students')->get();
    $cls = ($u->role === 'teacher' ? $classes->where('teacher_id', $u->id) : $classes)->pluck('id');
    $today = Attendance::whereIn('classroom_id', $cls)->whereDate('date', today())->get()->groupBy('classroom_id');
    $pc = fn($r) => $r->count() ? round($r->whereIn('status', ['present', 'late'])->count() * 100 / $r->count()) : null;
    $tiles = $classes->map(function ($c) use ($today, $pc) { $c->att = $pc($today[$c->id] ?? collect()); return $c; });
    $d = ['tiles' => $tiles, 'classes' => $classes->count(), 'students' => $tiles->sum('students_count'), 'att' => $pc($today->flatten())];

    $todo = [];
    if ($u->role !== 'accountant') {
      $editable = $u->role === 'teacher' ? $classes->where('teacher_id', $u->id)->pluck('id') : $cls;
      $nextWeek = now()->startOfWeek(\Carbon\Carbon::MONDAY)->addWeek()->toDateString();
      $planned = WeeklyTimetable::whereIn('classroom_id', $editable)->whereDate('week_start', $nextWeek)
        ->where('status', 'published')->pluck('classroom_id');
      foreach ($classes->filter(fn ($c) => $editable->contains($c->id) && !$planned->contains($c->id)) as $c)
        $todo[] = ['k' => 'cal', 't' => "Publish next week's timetable · {$c->name}", 'u' => "/classes/{$c->id}?week={$nextWeek}#timetable"];
      foreach ($tiles->filter(fn($c) => $c->att === null && $c->students_count > 0 && $editable->contains($c->id)) as $c) $todo[] = ['k' => 'cal', 't' => "Mark attendance · {$c->name}", 'u' => "/classes/{$c->id}#attendance"];
      foreach (Note::whereIn('classroom_id', $editable)->where('type', 'homework')->whereBetween('due_date', [today(), today()->addDays(3)])->orderBy('due_date')->take(4)->get() as $n)
        $todo[] = ['k' => 'note', 't' => "Homework due {$n->due_date->format('d M')} · {$n->title}", 'u' => "/classes/{$n->classroom_id}#notes"];
    }

    $d['week'] = collect(range(6, 0))->map(function ($i) use ($cls, $pc) {
      $day = today()->subDays($i);
      return ['l' => $day->format('D'), 'p' => $pc(Attendance::whereIn('classroom_id', $cls)->whereDate('date', $day)->get())];
    });

    $top = Kudo::whereIn('classroom_id', $cls)->where('created_at', '>=', now()->startOfMonth())->selectRaw('student_id, sum(points) as p')
      ->groupBy('student_id')->orderByDesc('p')->take(5)->get();
    $names = Student::withTrashed()->whereIn('id', $top->pluck('student_id'))->pluck('name', 'id');
    $d['stars'] = $top->map(fn($k) => ['n' => $names[$k->student_id] ?? '—', 'p' => $k->p]);

    if (in_array($u->role, ['admin', 'accountant'])) {
      $d += app(DashboardAnalytics::class)->financeTotals();
      $d += ['month' => Payment::whereYear('paid_on', now()->year)->whereMonth('paid_on', now()->month)->sum('amount'),
        'recent' => Payment::with(['student', 'fee'])->latest()->take(5)->get()];
      $byDay = Payment::where('paid_on', '>=', today()->subDays(6))->get(['paid_on', 'amount'])->groupBy(fn($p) => $p->paid_on->toDateString())->map->sum('amount');
      $d['paySpark'] = collect(range(6, 0))->map(fn($i) => (float) ($byDay[today()->subDays($i)->toDateString()] ?? 0))->all();
      if ($d['overdue']) $todo[] = ['k' => 'alert', 't' => "{$d['overdue']} overdue fee(s) to follow up", 'u' => '/fees?status=overdue'];
    }
    if ($u->role === 'admin') {
      $raw = request()->query('months', 6);
      $months = is_numeric($raw) && in_array((int) $raw, [3, 6, 12], true) ? (int) $raw : 6;
      $d['analytics'] = app(DashboardAnalytics::class)->overview($classes, $months);
    }
    $d['todo'] = $todo;
    $d['notices'] = \App\Support\Ann::unread($u)->with('school')->take(2)->get();
    return view('dashboard', $d);
  }
}
