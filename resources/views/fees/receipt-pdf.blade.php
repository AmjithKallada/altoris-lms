<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Payment receipt {{ $p->receipt_no }}</title>
  <style>
    @page { margin: 34px; }
    body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 11px; }
    .header { border-bottom: 2px solid #334ec8; padding-bottom: 14px; margin-bottom: 22px; }
    .header table, .details { width: 100%; border-collapse: collapse; }
    .header td { vertical-align: top; }
    .header td:last-child { text-align: right; }
    h1 { margin: 0 0 5px; font-size: 20px; }
    .subtitle, .muted { color: #637084; }
    .receipt-no { font-size: 14px; font-weight: bold; color: #334ec8; }
    .details th { width: 38%; text-align: left; color: #637084; font-weight: normal; }
    .details th, .details td { padding: 9px 7px; border-bottom: 1px solid #e4e8ef; }
    .details td { text-align: right; font-weight: bold; }
    .amount { margin-top: 18px; padding: 14px; background: #eef2ff; text-align: right; font-size: 17px; font-weight: bold; }
    .status { margin-top: 14px; text-align: right; color: #08785b; font-weight: bold; }
    .footer { margin-top: 42px; padding-top: 12px; border-top: 1px solid #e4e8ef; color: #637084; font-size: 10px; }
  </style>
</head>
<body>
  <div class="header">
    <table><tr>
      <td><h1>{{ $school->name }}</h1><div class="subtitle">Fee payment receipt</div></td>
      <td><div class="receipt-no">{{ $p->receipt_no }}</div><div>{{ $p->paid_on->format('d M Y') }}</div></td>
    </tr></table>
  </div>
  <table class="details">
    <tr><th>Student</th><td>{{ $student->name }}</td></tr>
    <tr><th>Class</th><td>{{ $class->name ?? '—' }}</td></tr>
    @if($student->parent_name)<tr><th>Parent</th><td>{{ $student->parent_name }}</td></tr>@endif
    <tr><th>Fee</th><td>{{ $fee->title }}</td></tr>
    <tr><th>Total fee</th><td>₹{{ number_format($fee->amount, 2) }}</td></tr>
    <tr><th>Payment method</th><td>{{ strtoupper($p->method) }}</td></tr>
    @if($p->note)<tr><th>Note</th><td>{{ $p->note }}</td></tr>@endif
    <tr><th>Balance after payment</th><td>₹{{ number_format(max(0, $after), 2) }}</td></tr>
  </table>
  <div class="amount">Amount received: ₹{{ number_format($p->amount, 2) }}</div>
  <div class="status">{{ $after <= 0 ? 'PAID IN FULL' : 'PAYMENT RECEIVED' }}</div>
  <div class="footer">This is a computer-generated receipt. {{ \App\Support\Brand::NAME }}</div>
</body>
</html>
