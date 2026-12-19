<?php
namespace App\Services;

use App\Models\{Assessment, Attendance, Fee, Note, Payment, Score, Student, WeeklyTimetable};
use Carbon\Carbon;
use App\Support\SqlDatePrefix;

class DashboardAnalytics {
  private function feeQuery() {
    $paid = Payment::selectRaw('fee_id, SUM(amount) as paid')->groupBy('fee_id');
    return Fee::query()->whereHas('student', fn ($q) => $q->whereNull('deleted_at'))
      ->leftJoinSub($paid, 'p', 'p.fee_id', '=', 'fees.id');
  }

  public function financeTotals(): array {
    $balance = 'CASE WHEN fees.amount > COALESCE(p.paid, 0) THEN fees.amount - COALESCE(p.paid, 0) ELSE 0 END';
    $row = $this->feeQuery()->selectRaw("COALESCE(SUM(fees.amount), 0) as billed,
      COALESCE(SUM(COALESCE(p.paid, 0)), 0) as collected, COALESCE(SUM($balance), 0) as outstanding,
      COALESCE(SUM(CASE WHEN date(fees.due_date) < ? AND ($balance) > 0 THEN 1 ELSE 0 END), 0) as overdue_count,
      COALESCE(SUM(CASE WHEN date(fees.due_date) < ? THEN ($balance) ELSE 0 END), 0) as overdue_amount",
      [today()->toDateString(), today()->toDateString()])->first();
    return ['billed' => (float) $row->billed, 'collected' => (float) $row->collected, 'out' => (float) $row->outstanding,
      'overdue' => (int) $row->overdue_count, 'overdueAmt' => (float) $row->overdue_amount,
      'pendingAmt' => max(0, (float) $row->outstanding - (float) $row->overdue_amount)];
  }

  public function overview($classes, int $months): array {
    $start = now()->startOfMonth()->subMonthsNoOverflow($months - 1);
    $end = now()->endOfMonth();
    $monthly = function ($query, string $date, string $value) use ($start, $end) {
      $period = SqlDatePrefix::of($date, 7);
      return $query->whereBetween($date, [$start->toDateString(), $end->copy()->endOfDay()->toDateTimeString()])
        ->selectRaw("$period as period, $value as value")->groupByRaw($period)->pluck('value', 'period');
    };
    $billed = $monthly(Fee::whereHas('student', fn ($q) => $q->whereNull('deleted_at')), 'due_date', 'SUM(amount)');
    $received = $monthly(Payment::query(), 'paid_on', 'SUM(amount)');
    // created_at is a timestamp, so the upper bound includes the entire final day.
    $createdPeriod = SqlDatePrefix::of('created_at', 7);
    $enrolled = Student::where('created_at', '>=', $start->copy()->startOfDay())
      ->where('created_at', '<=', $end->copy()->endOfDay())
      ->selectRaw("$createdPeriod as period, COUNT(*) as value")->groupByRaw($createdPeriod)->pluck('value', 'period');
    $scores = Score::join('assessments as a', 'a.id', '=', 'scores.assessment_id')->whereNotNull('scores.marks')->where('a.max_marks', '>', 0);
    $averages = $monthly((clone $scores), 'a.date', 'AVG(scores.marks * 100.0 / a.max_marks)');
    $trend = collect(range(0, $months - 1))->map(function ($i) use ($start, $billed, $received, $enrolled, $averages) {
      $date = $start->copy()->addMonthsNoOverflow($i); $key = $date->format('Y-m');
      return ['label' => $date->format('M y'), 'billed' => (float) ($billed[$key] ?? 0), 'received' => (float) ($received[$key] ?? 0),
        'enrolled' => (int) ($enrolled[$key] ?? 0), 'average' => isset($averages[$key]) ? round((float) $averages[$key], 1) : null];
    });
    $day = SqlDatePrefix::of('date', 10);
    $daily = Attendance::whereBetween('date', [today()->subDays(13)->toDateString(), today()->toDateString()])
      ->selectRaw("$day as day, status, COUNT(*) as total")->groupByRaw("$day, status")->get()->groupBy('day');
    $attendance = collect(range(13, 0))->map(function ($i) use ($daily) {
      $date = today()->subDays($i); $counts = ($daily[$date->toDateString()] ?? collect())->pluck('total', 'status');
      return ['label' => $date->format('d M'), 'counts' => $counts, 'total' => $counts->sum()];
    });
    $attendanceByClass = Attendance::whereDate('date', '>=', today()->subDays(29))->whereDate('date', '<=', today())
      ->selectRaw("classroom_id, COUNT(*) as total, SUM(CASE WHEN status IN ('present', 'late') THEN 1 ELSE 0 END) as attended")
      ->groupBy('classroom_id')->get()->keyBy('classroom_id');
    $scoresByClass = (clone $scores)->whereBetween('a.date', [today()->subDays(29)->toDateString(), today()->toDateString()])
      ->selectRaw('a.classroom_id as class_id, AVG(scores.marks * 100.0 / a.max_marks) as average')->groupBy('a.classroom_id')->pluck('average', 'class_id');
    $balances = $this->feeQuery()->selectRaw('fees.classroom_id as class_id, SUM(CASE WHEN fees.amount > COALESCE(p.paid, 0) THEN fees.amount - COALESCE(p.paid, 0) ELSE 0 END) as outstanding_total')
      ->groupBy('fees.classroom_id')->pluck('outstanding_total', 'class_id');
    $classRows = $classes->sortByDesc('students_count')->take(10)->values()->map(function ($c) use ($attendanceByClass, $scoresByClass, $balances) {
      $a = $attendanceByClass[$c->id] ?? null;
      return ['id' => $c->id, 'name' => $c->name, 'students' => $c->students_count,
        'attendance' => $a && $a->total ? round($a->attended * 100 / $a->total, 1) : null,
        'average' => isset($scoresByClass[$c->id]) ? round((float) $scoresByClass[$c->id], 1) : null,
        'balance' => (float) ($balances[$c->id] ?? 0)];
    });
    $methods = Payment::whereBetween('paid_on', [now()->startOfMonth()->toDateString(), today()->endOfDay()->toDateTimeString()])
      ->selectRaw('method, SUM(amount) as total')->groupBy('method')->orderByDesc('total')->pluck('total', 'method');
    $nextWeek = now()->startOfWeek(Carbon::MONDAY)->addWeek()->toDateString();
    return compact('trend', 'attendance', 'classRows', 'methods', 'months') + [
      'assessments' => Assessment::whereBetween('date', [now()->startOfMonth()->toDateString(), today()->toDateString()])->count(),
      'homework' => Note::where('type', 'homework')->whereBetween('created_at', [now()->startOfMonth(), now()])->count(),
      'publishedNext' => WeeklyTimetable::whereDate('week_start', $nextWeek)->where('status', 'published')->count(),
    ];
  }
}
