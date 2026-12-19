<?php
namespace App\Services;
use App\Models\{CompanyPayment, CompanyTicket};
use Illuminate\Support\Facades\DB;

class PlatformInsights {
  public function overview(): array {
    $driver = DB::connection()->getDriverName();
    $seconds = match ($driver) {
      'sqlite' => '(julianday(first_response_at) - julianday(created_at)) * 86400',
      'pgsql' => 'EXTRACT(EPOCH FROM (first_response_at - created_at))',
      default => 'TIMESTAMPDIFF(SECOND, created_at, first_response_at)',
    };
    $support = CompanyTicket::where('type', 'complaint')->whereIn('status', ['open', 'in_progress'])->count();
    $unanswered = CompanyTicket::where('type', 'complaint')->whereIn('status', ['open', 'in_progress'])->whereNull('first_response_at')->count();
    $response = CompanyTicket::where('created_at', '>=', now()->subDays(30))->whereNotNull('first_response_at')
      ->selectRaw("AVG($seconds) as average")->value('average');
    $start = today()->startOfMonth()->toDateString();
    $end = today()->endOfDay()->toDateTimeString();
    $revenue = DB::table('company_payment_allocations as a')
      ->join('company_payments as p', 'p.id', '=', 'a.payment_id')->join('company_invoices as i', 'i.id', '=', 'a.invoice_id')
      ->whereNull('p.voided_at')->whereBetween('p.paid_on', [$start, $end])
      ->selectRaw('i.package_name, i.institution_type, SUM(a.amount) as total')->groupBy('i.package_name', 'i.institution_type')->get();
    $received = CompanyPayment::whereNull('voided_at')->whereBetween('paid_on', [$start, $end])->sum('amount');
    return ['openComplaints' => $support, 'unanswered' => $unanswered,
      'responseMinutes' => $response === null ? null : round(max(0, $response) / 60, 1),
      'revenue' => $revenue, 'unallocated' => max(0, round((float) $received - $revenue->sum('total'), 2))];
  }
}
