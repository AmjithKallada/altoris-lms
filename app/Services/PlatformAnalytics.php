<?php
namespace App\Services;

use App\Models\{CompanyPayment, CompanyTicket, School, Student};

class PlatformAnalytics {
  public function overview(int $months): array {
    $start = now()->startOfMonth()->subMonthsNoOverflow($months - 1);
    $end = now()->endOfMonth()->endOfDay();
    $schools = School::whereBetween('created_at', [$start, $end])
      ->selectRaw('substr(created_at, 1, 7) as period, COUNT(*) as total')->groupByRaw('substr(created_at, 1, 7)')->pluck('total', 'period');
    $students = Student::withoutGlobalScope('school')->whereBetween('created_at', [$start, $end])
      ->selectRaw('substr(created_at, 1, 7) as period, COUNT(*) as total')->groupByRaw('substr(created_at, 1, 7)')->pluck('total', 'period');
    $payments = CompanyPayment::whereNull('voided_at')->whereBetween('paid_on', [$start->toDateString(), $end->toDateTimeString()])
      ->selectRaw('substr(paid_on, 1, 7) as period, SUM(amount) as total')->groupByRaw('substr(paid_on, 1, 7)')->pluck('total', 'period');
    $feedback = CompanyTicket::whereBetween('created_at', [$start, $end])
      ->selectRaw('substr(created_at, 1, 7) as period, type, COUNT(*) as total')
      ->groupByRaw('substr(created_at, 1, 7), type')->get()->groupBy('period');
    $trend = collect(range(0, $months - 1))->map(function ($i) use ($start, $schools, $students, $payments, $feedback) {
      $date = $start->copy()->addMonthsNoOverflow($i); $key = $date->format('Y-m');
      $f = ($feedback[$key] ?? collect())->pluck('total', 'type');
      return ['label' => $date->format('M y'), 'schools' => (int) ($schools[$key] ?? 0),
        'students' => (int) ($students[$key] ?? 0), 'payments' => (float) ($payments[$key] ?? 0),
        'complaints' => (int) ($f['complaint'] ?? 0), 'praises' => (int) ($f['praise'] ?? 0)];
    });
    $types = School::selectRaw("COALESCE(institution_type, 'school') as type, COUNT(*) as total")
      ->groupByRaw("COALESCE(institution_type, 'school')")->pluck('total', 'type');
    $methods = CompanyPayment::whereNull('voided_at')->whereBetween('paid_on', [now()->startOfMonth()->toDateString(), $end->toDateTimeString()])
      ->selectRaw('method, SUM(amount) as total')->groupBy('method')->orderByDesc('total')->pluck('total', 'method');
    return compact('trend', 'types', 'methods', 'months');
  }
}
