<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pay fee</title>@include('partials.favicon')
<style>body{font:15px Inter,system-ui,sans-serif;background:#f4f6fb;margin:0;padding:20px;color:#111827}
.c{max-width:420px;margin:auto;background:#fff;border:1px solid #e5e7eb;border-radius:14px;padding:26px;text-align:center}
.amt{font-size:34px;font-weight:700;margin:6px 0;color:#4f46e5}.btn{display:block;background:#4f46e5;color:#fff;text-decoration:none;padding:13px;border-radius:10px;font-weight:600;margin:14px 0}
.mut{color:#6b7280}code{background:#f3f4f6;padding:4px 8px;border-radius:6px}#qr{display:flex;justify-content:center;margin:14px 0}</style><link rel="stylesheet" href="/css/cosmos-public.css?v=1">@include('partials.theme-head')@include('partials.school-brand', ['school' => $school])</head><body class="public-cosmos"><div class="theme-public-bar">@include('partials.theme-toggle')</div>
<div class="c"><div style="display:flex;justify-content:center;margin-bottom:6px">@include('partials.emblem', ['school' => $school])</div><div class="mut">{{ $school->name }}</div><h2 style="margin:4px 0">{{ $fee->student->name }}</h2><div class="mut">{{ $fee->title }} · due {{ $fee->due_date->format('d M Y') }}</div>
@if($fee->balance <= 0)<div style="display:flex;justify-content:center;margin:10px 0">@include('partials.seal', ['school' => $school, 'ref' => 'FEE PAID IN FULL', 'date' => today()->format('d M Y')])</div><p class="mut">No balance pending. Thank you!</p>
@else<div class="amt">₹{{ number_format($fee->balance, 2) }}</div>
@if($link)<a class="btn" href="{{ $link }}">Pay with UPI app</a><div class="mut">or scan with any UPI app</div><div id="qr"></div><div>UPI ID: <code>{{ $school->upi_id }}</code></div>
@elseif($school->upi_qr)<div id="qr"><img src="{{ $school->upi_qr }}" width="220" alt="UPI QR"></div><div class="mut">Scan with any UPI app and enter ₹{{ number_format($fee->balance, 2) }}</div>
@else<p class="mut">Please contact the school office to pay.</p>@endif
<p class="mut" style="font-size:13px">After payment the school will confirm and send your receipt.</p>@endif</div>
@if($link)<script src="/js/qr-local.js?v=1"></script><script>new QRCode(document.getElementById('qr'),{text:@json($link),width:220,height:220})</script>@endif
<p style="text-align:center;color:#94a3b8;font-size:12px;margin:18px 0 30px">Powered by <b style="letter-spacing:.12em">{{ \App\Support\Brand::NAME }}</b> · {{ \App\Support\Brand::PARENT }}</p></body></html>
