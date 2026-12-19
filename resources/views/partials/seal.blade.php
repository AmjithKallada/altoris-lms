@php($__sz = $size ?? ($school->seal_size ?: 120))@php($__lb = $label ?? 'PAID')@php($__c = $color ?? '#059669')@php($__id = 's'.uniqid())
@php($__nm = mb_strtoupper(mb_substr(trim($school->name), 0, 34)))@php($__nl = mb_strlen($__nm))@php($__fs = $__nl <= 14 ? 10 : ($__nl <= 22 ? 8.5 : ($__nl <= 28 ? 7.2 : 6.2)))
@php($__ref = mb_strtoupper(mb_substr($ref ?? 'OFFICIAL RECEIPT', 0, 26)))@php($__dt = mb_strtoupper($date ?? now()->format('d M Y')))@php($__ls = mb_strlen($__lb) > 5 ? 13 : 22)
@if($school->seal)<img src="{{ $school->seal }}" alt="Paid" style="width:{{ $__sz }}px;height:{{ $__sz }}px;object-fit:contain;transform:rotate(-8deg)">
@else<svg width="{{ $__sz }}" height="{{ $__sz }}" viewBox="0 0 120 120" style="transform:rotate(-10deg)" role="img" aria-label="{{ $__lb }}" font-family="Nunito,Arial,sans-serif" fill="{{ $__c }}">
<defs><path id="t{{ $__id }}" d="M20,60 A40,40 0 0 1 100,60"/><path id="b{{ $__id }}" d="M12,60 A48,48 0 0 0 108,60"/></defs>
<g opacity=".93"><circle cx="60" cy="60" r="57" fill="none" stroke="{{ $__c }}" stroke-width="3"/><circle cx="60" cy="60" r="53" fill="none" stroke="{{ $__c }}" stroke-width="1"/>
<circle cx="60" cy="60" r="34" fill="{{ $__c }}" fill-opacity=".06" stroke="{{ $__c }}" stroke-width="1.6"/>
<text font-size="{{ $__fs }}" font-weight="800" letter-spacing=".9" text-anchor="middle"><textPath href="#t{{ $__id }}" startOffset="50%">{{ $__nm }}</textPath></text>
<text font-size="6.6" font-weight="800" letter-spacing="1.1" text-anchor="middle"><textPath href="#b{{ $__id }}" startOffset="50%">{{ $__ref }}</textPath></text>
<circle cx="13" cy="60" r="1.9"/><circle cx="107" cy="60" r="1.9"/>
<text x="60" y="45" text-anchor="middle" font-size="6.5" letter-spacing="2">★ ★ ★</text>
<line x1="34" y1="49.5" x2="86" y2="49.5" stroke="{{ $__c }}" stroke-width="1"/><line x1="34" y1="{{ $__ls > 15 ? 74 : 71 }}" x2="86" y2="{{ $__ls > 15 ? 74 : 71 }}" stroke="{{ $__c }}" stroke-width="1"/>
<text x="60" y="{{ $__ls > 15 ? 68 : 64 }}" text-anchor="middle" font-size="{{ $__ls }}" font-weight="900" letter-spacing="1">{{ $__lb }}</text>
<text x="60" y="{{ $__ls > 15 ? 84 : 81 }}" text-anchor="middle" font-size="6.8" font-weight="800" letter-spacing=".8">{{ $__dt }}</text></g></svg>@endif
