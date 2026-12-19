@extends('layouts.app')
@section('content')
<h2>Settings</h2><p class="sub">Applies to your school only.</p>
@if(session('ok'))<div class="card" style="border-color:var(--ok);color:var(--ok)">{{ session('ok') }}</div>@endif
@foreach($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
<form method="post" action="/settings" enctype="multipart/form-data">@csrf
@php($pk = $s->package)@php($used = \App\Models\Student::count())
<div class="card"><h3>Your package</h3>@if($pk)<div class="row" style="margin-top:0"><b style="font-size:18px">{{ $pk->name }}</b><span class="chip">{{ $s->custom_price !== null ? '₹'.number_format($s->custom_price).' (custom) / '.($pk->period === 'yearly' ? 'year' : 'month') : $pk->summary() }}</span>@if($s->expires_on)<span class="chip warn">Renews / expires {{ $s->expires_on->format('d M Y') }}</span>@endif</div>
<p class="mut" style="margin:6px 0">{{ $used }}{{ $pk->student_limit ? ' of '.$pk->student_limit : '' }} students used</p>@if($pk->student_limit)<div class="bar"><i style="width:{{ min(100, round($used * 100 / $pk->student_limit)) }}%"></i></div>@endif
@else<span class="mut">No package assigned yet. Contact the platform admin.</span>@endif</div>
<div class="card"><h3>Institute appearance</h3><p class="mut">Choose the accent used in your workspace, student portal and payment pages. Light and dark mode remain personal preferences.</p>
  <label class="f">Brand colour
    <input type="color" id="brandColor" name="brand_color" value="{{ old('brand_color', $s->brand_color ?: '#4f46e5') }}" style="width:80px;height:44px;padding:3px">
  </label>
  <div class="brand-presets" aria-label="Suggested colours">
    @foreach(['#4f46e5' => 'Indigo', '#0369a1' => 'Ocean', '#047857' => 'Forest', '#9f1239' => 'Berry', '#b45309' => 'Amber', '#4338ca' => 'Violet'] as $color => $label)
      <button type="button" class="brand-choice" data-brand-color="{{ $color }}" style="--swatch:{{ $color }}" aria-label="{{ $label }}" title="{{ $label }}"></button>
    @endforeach
  </div>
  <div class="brand-preview" id="brandPreview"><span class="brand-preview-swatch"></span><div><b>Appearance preview</b><div class="mut">Buttons and accents use your chosen colour.</div></div><span class="brand-preview-button">Preview button</span></div>
</div>
<div class="card"><h3>School emblem &amp; paid seal</h3><p class="mut">Shown on receipts, the parent portal and payment pages. Leave empty to use the built-in defaults; upload your own to replace them. PNG, JPG, WebP or SVG, max 300 KB.</p>
<div class="row" style="align-items:flex-start;gap:36px">
<div style="flex:1;min-width:250px"><b>Emblem</b>
<div id="emPrev" style="min-height:70px;margin:10px 0">@include('partials.emblem', ['school' => $s])</div>
<input type="file" name="emblem" id="emFile" accept="image/*">
<label class="f" style="margin-top:12px">Size · <span id="emV">{{ old('emblem_size', $s->emblem_size) }}</span> px<input type="range" name="emblem_size" id="emRange" min="32" max="160" value="{{ old('emblem_size', $s->emblem_size) }}"></label>
@if($s->emblem)<label><input type="checkbox" name="remove_emblem" value="1"> Remove my emblem (use default)</label>@endif</div>
<div style="flex:1;min-width:250px"><b>Paid seal</b>
<div id="sePrev" style="min-height:90px;margin:10px 0">@include('partials.seal', ['school' => $s])</div>
<input type="file" name="seal" id="seFile" accept="image/*">
<label class="f" style="margin-top:12px">Size · <span id="seV">{{ old('seal_size', $s->seal_size) }}</span> px<input type="range" name="seal_size" id="seRange" min="80" max="220" value="{{ old('seal_size', $s->seal_size) }}"></label>
@if($s->seal)<label><input type="checkbox" name="remove_seal" value="1"> Remove my seal (use default)</label>@endif</div></div></div>
<div class="card"><h3>Institution profile</h3><p class="mut">Changes the wording across the app (Class / Course / Batch, Teacher / Faculty / Tutor) and who receives notifications.</p>
<div class="row"><label class="f" style="flex:1;min-width:240px">Institution name<input name="name" required maxlength="120" value="{{ old('name', $s->name) }}"></label>
<label class="f" style="flex:1;min-width:200px">Institution type<select name="institution_type"><option value="school" @selected(old('institution_type', $s->institution_type) === 'school')>School</option><option value="college" @selected(old('institution_type', $s->institution_type) === 'college')>College / University</option><option value="tuition" @selected(old('institution_type', $s->institution_type) === 'tuition')>Tuition / Coaching centre</option></select></label>
<label class="f" style="flex:1;min-width:200px">Send notifications to<select name="notify_target"><option value="guardian" @selected(old('notify_target', $s->notify_target) === 'guardian')>Parents / guardians</option><option value="student" @selected(old('notify_target', $s->notify_target) === 'student')>Students directly</option><option value="both" @selected(old('notify_target', $s->notify_target) === 'both')>Both</option></select></label>
<label class="f" style="flex:1;min-width:200px">Marks shown as<select name="grade_scale"><option value="percent" @selected(old('grade_scale', $s->grade_scale) === 'percent')>Percentage</option><option value="grades" @selected(old('grade_scale', $s->grade_scale) === 'grades')>Percentage + letter grade</option></select></label></div></div>
<div class="card"><h3>Attendance streaks 🔥</h3><p class="mut">A streak counts consecutive <b>on-time</b> days (marked Present). Being Late or Absent is a “slip”. Slips you forgive each month won’t break the streak; leave days are ignored.</p>
<label class="f" style="max-width:280px">Slips forgiven per month<input type="number" name="streak_grace" min="0" max="5" value="{{ old('streak_grace', $s->streak_grace ?? 2) }}"></label></div>
<div class="card"><h3>Default term fee</h3><p class="mut">What every student pays each @tl('term'). It is billed automatically (options below) and shows up in Fees &amp; Payments. A single @tl('class') can override the amount.</p>
<div class="row"><label class="f" style="flex:1;min-width:260px">Fee title<input name="fee_title" value="{{ old('fee_title', $s->fee_title) }}" placeholder="{term} Tuition Fee"><small class="mut" style="font-weight:400">Use {term} for the @tl('term') name, e.g. “{term} Tuition Fee”. Without it, the @tl('term') name is added automatically.</small></label>
<label class="f">Amount per @tl('term') (₹)<input name="fee_amount" type="number" step="0.01" min="0" value="{{ old('fee_amount', $s->fee_amount) }}"></label>
<label class="f">Due after (days)<input name="fee_due_days" type="number" min="0" max="365" value="{{ old('fee_due_days', $s->fee_due_days) }}"></label></div>
<label><input type="checkbox" name="auto_bill_students" value="1" @checked($s->auto_bill_students)> Bill new students automatically when they join</label><br>
<div style="height:8px"></div><label><input type="checkbox" name="auto_bill_terms" value="1" @checked($s->auto_bill_terms)> Bill all students automatically when a new @tl('term') is created</label></div>

<div class="card"><h3>Notification mode</h3><p class="mut">Channels your school uses to contact parents. Disabled channels are hidden and never used.</p>
@foreach(['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'] as $k => $l)
<label style="margin-right:18px"><input type="checkbox" name="channels[]" value="{{ $k }}" @checked(in_array($k, old('channels', $s->channels)))> {{ $l }}</label>@endforeach</div>

<div class="card"><h3>UPI payments</h3><p class="mut">A UPI ID creates a QR with the amount pre-filled and a “Pay with UPI app” link in reminders. Or upload your own QR image (used when no UPI ID is set).</p>
<div class="row" style="align-items:flex-start"><div style="flex:1;min-width:240px">
<label class="f">UPI ID<input name="upi_id" id="upi_id" placeholder="school@okbank" value="{{ old('upi_id', $s->upi_id) }}"></label>
<label class="f">Payee name<input name="upi_name" id="upi_name" placeholder="{{ $s->name }}" value="{{ old('upi_name', $s->upi_name) }}"></label>
<label class="f">Upload QR image (PNG/JPG, max 400 KB)<input type="file" name="qr" accept="image/*"></label>
@if($s->upi_qr)<label><input type="checkbox" name="remove_qr" value="1"> Remove uploaded QR</label>@endif</div>
<div style="text-align:center"><div id="qr"></div><small class="mut" id="qrNote"></small></div></div></div>
<button>Save settings</button></form>
<div class="card settings-reset"><h3>Restore defaults</h3>
  <p class="mut">Reset appearance, notification, grading, attendance and default billing preferences. Institution identity, package, UPI details and uploaded images are kept. Existing records are unchanged.</p>
  <form method="post" action="/settings/reset" onsubmit="return confirm('Restore settings to their defaults? This changes future billing and notification preferences.')">@csrf
    <button type="submit" class="danger">Reset settings</button>
  </form>
</div>

@push('js')
<script src="/js/qr-local.js?v=1"></script>
<script>
const brandInput=document.getElementById('brandColor'), brandPreview=document.getElementById('brandPreview');
function updateBrandPreview(){
 const color=brandInput.value, rgb=[1,3,5].map(i=>parseInt(color.slice(i,i+2),16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);
 const l=.2126*rgb[0]+.7152*rgb[1]+.0722*rgb[2];
 brandPreview.style.setProperty('--preview-color',color);
 brandPreview.style.setProperty('--preview-on',1.05/(l+.05)>=(l+.05)/.05?'#fff':'#000');
 document.querySelectorAll('[data-brand-color]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.brandColor===color)));
}
brandInput.addEventListener('input',updateBrandPreview);
document.querySelectorAll('[data-brand-color]').forEach(b=>b.addEventListener('click',()=>{brandInput.value=b.dataset.brandColor;updateBrandPreview()}));
updateBrandPreview();
const IMG=@json($s->upi_qr), NAME=@json($s->name);
function draw(){const id=$('#upi_id').val().trim();$('#qr').empty();
 if(/^[\w.\-]{2,}@[A-Za-z]{2,}$/.test(id)){new QRCode($('#qr')[0],{text:'upi://pay?pa='+encodeURIComponent(id)+'&pn='+encodeURIComponent($('#upi_name').val()||NAME)+'&cu=INR',width:170,height:170});$('#qrNote').text('Preview (amount added per payment)')}
 else if(IMG){$('#qr').html('<img src="'+IMG+'" width="170">');$('#qrNote').text('Uploaded QR')}else $('#qrNote').text('No UPI set');}
$('#upi_id,#upi_name').on('input',draw);draw();
function sz(range,box,val){$(range).on('input',function(){$(box).find('img,svg').css({width:this.value+'px',height:this.value+'px'});$(val).text(this.value)})}
function pv(file,box,range){$(file).on('change',function(){const f=this.files[0];if(!f)return;const r=new FileReader();r.onload=e=>$(box).html('<img src="'+e.target.result+'" style="width:'+$(range).val()+'px;height:'+$(range).val()+'px;object-fit:contain">');r.readAsDataURL(f)})}
sz('#emRange','#emPrev','#emV');sz('#seRange','#sePrev','#seV');pv('#emFile','#emPrev','#emRange');pv('#seFile','#sePrev','#seRange');
</script>
@endpush
@endsection
