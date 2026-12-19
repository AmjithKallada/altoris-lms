<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $p->receipt_no }}</title>@include('partials.favicon')
<style>body{font:15px Inter,system-ui,sans-serif;background:#f4f6fb;margin:0;padding:24px;color:#111827}
.r{position:relative;max-width:640px;margin:auto;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:32px}
.h{display:flex;justify-content:space-between;border-bottom:2px solid #4f46e5;padding-bottom:14px;margin-bottom:18px}.h h1{margin:0;font-size:22px}
table{width:100%;border-collapse:collapse}td{padding:9px 0;border-bottom:1px solid #f0f1f5}td:last-child{text-align:right;font-weight:600}
.tot td{font-size:18px;border-bottom:0;color:#4f46e5}.paid{display:inline-block;border:2px solid #059669;color:#059669;padding:2px 12px;border-radius:6px;font-weight:700;transform:rotate(-4deg)}
.sig{margin-top:46px;display:flex;justify-content:space-between;color:#6b7280;font-size:13px}button{background:#4f46e5;color:#fff;border:0;padding:10px 18px;border-radius:8px;cursor:pointer;margin:0 auto 16px;display:block}
@media print{body{background:#fff;padding:0}.r{border:0}button{display:none}}</style><link rel="stylesheet" href="/css/cosmos-public.css?v=1">@include('partials.theme-head')@include('partials.school-brand', ['school' => $school])</head><body class="public-cosmos"><div class="theme-public-bar">@include('partials.theme-toggle')</div>
<button onclick="window.print()">Print / Save as PDF</button>
<div class="r"><div class="h"><div style="display:flex;gap:14px;align-items:center">@include('partials.emblem', ['school' => $school])<div><h1>{{ $school->name }}</h1><div style="color:#6b7280">Fee payment receipt</div></div></div>
<div style="text-align:right"><b>{{ $p->receipt_no }}</b><br>{{ $p->paid_on->format('d M Y') }}</div></div>
<table><tr><td>Student</td><td>{{ $student->name }}</td></tr><tr><td>Class</td><td>{{ $class->name ?? '' }}</td></tr>
@if($student->parent_name)<tr><td>Parent</td><td>{{ $student->parent_name }}</td></tr>@endif
<tr><td>Fee</td><td>{{ $fee->title }}</td></tr><tr><td>Total fee</td><td>₹{{ number_format($fee->amount, 2) }}</td></tr>
<tr><td>Payment method</td><td>{{ strtoupper($p->method) }}</td></tr>@if($p->note)<tr><td>Note</td><td>{{ $p->note }}</td></tr>@endif
<tr><td>Balance after this payment</td><td>₹{{ number_format(max(0, $after), 2) }}</td></tr>
<tr class="tot"><td>Amount received</td><td>₹{{ number_format($p->amount, 2) }}</td></tr></table>
<div style="display:flex;justify-content:flex-end;margin-top:8px">@include('partials.seal', ['school' => $school, 'label' => $after <= 0 ? 'PAID' : 'RECEIVED', 'color' => $after <= 0 ? '#059669' : '#d97706', 'ref' => $p->receipt_no, 'date' => $p->paid_on->format('d M Y')])</div>
<div class="sig"><span>This is a computer-generated receipt.</span><span>Authorised signature</span></div></div><p style="text-align:center;color:#9ca3af;font-size:12px;margin:14px 0 0">Powered by <b style="letter-spacing:.12em">{{ \App\Support\Brand::NAME }}</b></p></body></html>
