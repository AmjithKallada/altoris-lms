@extends('layouts.app')
@section('content')
<div class="row"><div style="margin-right:auto"><h2>Fees &amp; Payments</h2><p class="sub" style="margin:0">Invoice students, collect payments, send reminders and receipts.</p></div>
@if(auth()->user()->role === 'admin')<a class="btn alt" href="/fees/calendar">Calendar</a>@endif
@if($hasStudents)<button class="alt" id="genBtn">⟳ Bill this period</button><button id="addFeeBtn"><svg class="i"><use href="#i-rupee"/></svg> Add fee</button>@endif</div>
@if(!$hasClasses)<div class="card" style="text-align:center;margin-top:16px"><h3>No @tl('classes') yet</h3><p class="mut">Fees are billed to students. Create a @tl('class') and add students first.</p><a class="btn" href="/classes">Go to @t('classes')</a></div>
@elseif(!$hasStudents)<div class="card" style="text-align:center;margin-top:16px"><h3>No students yet</h3><p class="mut">Add students to a @tl('class') — they will appear here, ready to be billed.</p><a class="btn" href="/classes">Add students</a></div>
@endif
@if($unbilled->total())<div class="card" style="border-left:5px solid var(--warn);margin-top:16px"><div class="row" style="margin-top:0"><h3 style="margin:0;margin-right:auto">⚠️ {{ $unbilled->total() }} student(s) not billed yet</h3><button id="billSel">Add to payments</button></div>
<p class="mut" style="margin-top:0">The default fee from Settings (or the @tl('class') fee) for the current @tl('term') is used. Untick anyone you don’t want to bill on this page.</p>
<div class="tw"><table><tr><th><input type="checkbox" id="allU" checked></th><th>Student</th><th>@t('class')</th><th>@t('term')</th><th>Fee</th></tr>
@foreach($unbilled as $x)<tr><td>@if($x['amount'] > 0)<input type="checkbox" class="selU" value="{{ $x['s']->id }}" checked>@endif</td><td><div class="who">@include('partials.avatar', ['n' => $x['s']->name])<span>{{ $x['s']->name }}</span></div></td><td>{{ $x['c']->name }}</td><td>{{ $x['t']->name ?? '—' }}</td>
<td>@if($x['amount'] > 0)<b>₹{{ number_format($x['amount']) }}</b>@else<span class="mut">No fee set — add one in Settings or on the @tl('class')</span>@endif</td></tr>@endforeach</table></div>
{{ $unbilled->links() }}</div>
@endif
<div class="grid" style="margin-top:16px">
<div class="stat"><span class="ic c1"><svg class="i"><use href="#i-rupee"/></svg></span><div><small>Billed</small><b data-count="{{ $totals['billed'] }}" data-pre="₹">₹0</b></div></div>
<div class="stat"><span class="ic c2"><svg class="i"><use href="#i-check"/></svg></span><div><small>Collected</small><b data-count="{{ $totals['paid'] }}" data-pre="₹">₹0</b></div></div>
<div class="stat"><span class="ic c3"><svg class="i"><use href="#i-alert"/></svg></span><div><small>Outstanding</small><b data-count="{{ $totals['due'] }}" data-pre="₹">₹0</b></div></div></div>

<div class="card"><form method="get" class="row">
<input id="q" name="q" value="{{ request('q') }}" placeholder="Search student…" style="min-width:200px"><select name="class_id" onchange="this.form.submit()"><option value="">All @tl('classes')</option>@foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id')==$c->id)>{{ $c->name }}</option>@endforeach</select>
<select name="status" onchange="this.form.submit()"><option value="">All status</option>@foreach(['pending','partial','overdue','paid'] as $s)<option value="{{ $s }}" @selected(request('status')==$s)>{{ ucfirst($s) }}</option>@endforeach</select>
<span style="margin-left:auto" class="mut">Notify via</span>
@include('partials.channels')<button type="submit">Search</button><button type="button" class="alt" id="remOver">Remind all overdue</button><button type="button" class="alt" id="remAll">Remind all unpaid</button></form></div>

<div class="card tw"><table><tr><th>Student</th><th>@t('class')</th><th>Fee</th><th>Amount</th><th>Paid</th><th>Balance</th><th>Due</th><th>Status</th><th>Receipts</th><th></th></tr>
@forelse($fees as $f)<tr class="frow"><td>@include('partials.avatar', ['n' => $f->student->name]){{ $f->student->name }}</td><td>{{ $f->classroom->name ?? '' }}</td><td>{{ $f->title }}</td>
<td>₹{{ number_format($f->amount, 2) }}</td><td>₹{{ number_format($f->paid, 2) }}<div class="pbar"><i style="width:{{ $f->amount > 0 ? round($f->paid * 100 / $f->amount) : 0 }}%"></i></div></td><td><b>₹{{ number_format($f->balance, 2) }}</b></td>
<td>{{ $f->due_date->format('d M Y') }}</td><td><span class="badge b-{{ $f->status }}">{{ ucfirst($f->status) }}</span></td>
<td>@foreach($f->payments as $p)<a href="{{ URL::signedRoute('receipt', $p) }}" target="_blank" rel="noopener" title="View and share receipt">{{ $p->receipt_no }}</a> <a href="{{ URL::signedRoute('receipt.download', $p) }}" title="Download PDF">PDF</a> <a href="#" class="sendR mut" data-id="{{ $p->id }}" title="Send receipt to parent">✉</a><br>@endforeach</td>
<td style="white-space:nowrap">@if($f->balance > 0)<button class="sm payBtn" data-id="{{ $f->id }}" data-who="{{ $f->student->name }} — {{ $f->title }}" data-bal="{{ $f->balance }}">Collect</button> <button class="sm alt remBtn" data-id="{{ $f->id }}">Remind</button>@endif</td></tr>
@empty<tr><td colspan="10" class="mut">No matching fees.</td></tr>@endforelse</table>{{ $fees->links() }}</div>

<dialog id="feeDlg"><h3>Add fee</h3>
<label class="f">Class<select id="f_class">@foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label class="f">Find student<input id="f_search" placeholder="Search by name"></label>
<label class="f">Student (leave blank for whole class)<select id="f_stu"><option value="">Whole class</option></select></label>
<label class="f">Title<input id="f_title" placeholder="Term 1 tuition fee"></label>
<label class="f">Amount (₹)<input id="f_amt" type="number" min="1" step="0.01"></label>
<label class="f">Due date<input id="f_due" type="date" value="{{ today()->addDays(15)->toDateString() }}"></label>
<div class="row"><button id="saveFee">Create</button><button class="alt" onclick="this.closest('dialog').close()">Cancel</button></div></dialog>

<dialog id="payDlg"><h3>Collect payment</h3><p class="mut" id="p_who"></p><input type="hidden" id="p_fee">
<label class="f">Amount (₹)<input id="p_amt" type="number" step="0.01" min="0.01"></label>
<label class="f">Method<select id="p_method"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option><option value="bank">Bank transfer</option><option value="cheque">Cheque</option></select></label>
<label class="f">Date<input id="p_date" type="date" value="{{ today()->toDateString() }}"></label>
<label class="f">Note (optional)<input id="p_note" maxlength="150"></label>
<label><input type="checkbox" id="p_send" checked> Send receipt to parent</label>
<div id="upiBox" style="text-align:center;display:none;margin:8px 0"><div id="qr" style="display:flex;justify-content:center"></div><small class="mut" id="upiTxt"></small></div>
<div class="row"><button id="savePay">Save &amp; generate receipt</button><button class="alt" onclick="this.closest('dialog').close()">Cancel</button></div></dialog>

@push('js')
<script src="/js/qr-local.js?v=1"></script>
<script>
const UPI=@json(['id' => $school->upi_id, 'name' => $school->upi_name ?: $school->name, 'img' => $school->upi_qr]);
function drawQR(){if(!UPI.id&&!UPI.img)return;const on=$('#p_method').val()=='upi';$('#upiBox').toggle(on);if(!on)return;$('#qr').empty();
 if(UPI.id){const a=parseFloat($('#p_amt').val())||0;new QRCode($('#qr')[0],{text:'upi://pay?pa='+encodeURIComponent(UPI.id)+'&pn='+encodeURIComponent(UPI.name)+(a?'&am='+a.toFixed(2):'')+'&cu=INR&tn='+encodeURIComponent('School fee'),width:170,height:170});$('#upiTxt').text('Scan to pay · '+UPI.id)}
 else{$('#qr').html('<img src="'+UPI.img+'" width="170">');$('#upiTxt').text('Scan to pay')}}
$('#p_method,#p_amt').on('change input',drawQR);
const ch=()=>$('.ch:checked').map((i,e)=>e.value).get(), rl=()=>setTimeout(()=>location.reload(),1100);
$('#allU').change(function(){$('.selU').prop('checked',this.checked)});
$('#billSel').click(()=>{const ids=$('.selU:checked').map((i,e)=>e.value).get();if(!ids.length)return toast('Select students first',true);post('/fees/bill-students',{ids:ids},rl)});
$('#genBtn').click(()=>{const t=prompt('Fee title for this billing period (students already billed under this title are skipped):',@json(($school->fee_title ?: 'Fee').' – '.now()->format('M Y')));if(t)post('/fees/generate',{title:t},rl)});
$('#addFeeBtn').click(()=>$('#feeDlg')[0].showModal());
let studentRequest=null, studentTimer;
function loadFeeStudents(){
 const c=$('#f_class').val();if(studentRequest)studentRequest.abort();
 const searching=!!$('#f_search').val();
 $('#f_stu').empty().append(new Option(searching?'Select a matching student':'Whole class',''));
 if(!c)return;
 studentRequest=$.getJSON('/fees/students',{classroom_id:c,q:$('#f_search').val()},rows=>{
   rows.forEach(s=>$('#f_stu').append(new Option(s.name,s.id)));
 });
}
$('#f_class').change(()=>{$('#f_search').val('');loadFeeStudents()});
$('#f_search').on('input',()=>{clearTimeout(studentTimer);studentTimer=setTimeout(loadFeeStudents,250)});
loadFeeStudents();
$('#saveFee').click(()=>{
 if($('#f_search').val()&&!$('#f_stu').val())return toast('Select a matching student or clear the search to bill the whole class',true);
 post('/fees',{classroom_id:$('#f_class').val(),student_id:$('#f_stu').val(),title:$('#f_title').val(),amount:$('#f_amt').val(),due_date:$('#f_due').val()},rl);
});
$('.payBtn').click(function(){const d=$(this).data();$('#p_fee').val(d.id);$('#p_who').text(d.who+' · balance ₹'+d.bal);$('#p_amt').val(d.bal);$('#p_method').val(UPI.id||UPI.img?'upi':'cash');$('#payDlg')[0].showModal();drawQR()});
$('#savePay').click(()=>post('/fees/'+$('#p_fee').val()+'/pay',{amount:$('#p_amt').val(),method:$('#p_method').val(),paid_on:$('#p_date').val(),note:$('#p_note').val(),send:$('#p_send').is(':checked')?1:0,channels:ch()},()=>{confetti();setTimeout(()=>location.reload(),2000)}));
$('.remBtn').click(function(){post('/fees/'+$(this).data('id')+'/remind',{channels:ch()})});
$('.sendR').click(function(e){e.preventDefault();post('/receipts/'+$(this).data('id')+'/send',{channels:ch()})});
const all=s=>confirmAction('Send reminders to all parents with '+(s=='all'?'unpaid':'overdue')+' fees?').then(confirmed=>{if(confirmed)post('/fees/remind-all',{scope:s,channels:ch(),class_id:'{{ request('class_id') }}'})});
$('#remOver').click(()=>all('overdue'));$('#remAll').click(()=>all('all'));
</script>
@endpush
@endsection
