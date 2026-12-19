@extends('layouts.app')
@section('content')
@php($u = auth()->user())@php($super = $u->role === 'superadmin')
@php($icons = ['info' => '📢', 'important' => '⚠️', 'maintenance' => '🛠️'])@php($aud = ['admins' => 'School admins', 'staff' => 'All staff', 'students' => 'Students & guardians', 'everyone' => 'Everyone'])
<div class="row"><div style="margin-right:auto"><h2>Announcements</h2><p class="sub" style="margin:0">{{ $super ? 'Send common updates to schools, staff and students.' : 'Updates from the platform and from your school.' }}</p></div>
@if($mgr)<button id="aNew"><svg class="i"><use href="#i-plus"/></svg> New announcement</button>@endif</div>

@unless($super)
<div style="margin-top:18px">@forelse($feed as $a)
<div class="card notice n-{{ $a->type }}"><span class="ni">{{ $icons[$a->type] }}</span><div style="flex:1;min-width:0">
<div class="row" style="margin:0"><b style="font-size:16px">{{ $a->title }}</b>@if(in_array($a->id, $unread))<span class="chip ok">New</span>@endif
@if($a->pinned)<span class="chip warn">📌 Pinned</span>@endif</div>
<p style="margin:6px 0;white-space:pre-wrap">{{ $a->body }}</p>
<small class="mut">{{ $a->school_id ? 'From '.($a->school->name ?? 'your school') : 'From ALTIORA' }} · {{ $a->created_at->format('d M Y, h:i A') }}@if($a->expires_on) · until {{ $a->expires_on->format('d M') }}@endif</small></div></div>
@empty<div class="card mut" style="text-align:center">You’re all caught up — no announcements right now.</div>@endforelse</div>
@endunless

@if($mgr)
<div class="card tw"><h3 style="margin-top:6px">{{ $super ? 'Platform announcements' : 'Announcements sent by your school' }}</h3><table><tr><th>Title</th><th>To</th>@if($super)<th>Institutions</th>@endif<th>Expires</th><th>Posted</th><th></th></tr>
@forelse($sent as $a)<tr><td><b>{{ $a->title }}</b> <span class="chip {{ $a->type === 'important' ? 'warn' : '' }}">{{ $a->type }}</span><br><small class="mut">{{ \Illuminate\Support\Str::limit($a->body, 90) }}</small></td>
<td class="nw">{{ $aud[$a->audience] }}</td>@if($super)<td class="nw">{{ $a->institution_type ? ucfirst($a->institution_type) : 'All' }}</td>@endif
<td class="nw">{{ $a->expires_on ? $a->expires_on->format('d M Y') : '—' }}</td><td class="nw">{{ $a->created_at->format('d M Y') }}</td>
<td><button class="danger sm delA" data-id="{{ $a->id }}" style="color:var(--bad)">Delete</button></td></tr>
@empty<tr><td colspan="6" class="mut">Nothing sent yet.</td></tr>@endforelse</table></div>

@php($chs = $super ? ['whatsapp', 'sms', 'email'] : \App\Models\School::current()->channels)
<dialog id="aDlg"><h3>New announcement</h3>
<label class="f">Title<input id="a_title" maxlength="120"></label>
<label class="f">Message<textarea id="a_body" rows="4" maxlength="2000"></textarea></label>
<div class="row"><label class="f" style="flex:1">Type<select id="a_kind"><option value="info">📢 Information</option><option value="important">⚠️ Important</option><option value="maintenance">🛠️ Maintenance</option></select></label>
<label class="f" style="flex:1">Send to<select id="a_aud">@if($super)<option value="admins">School admins only</option>@endif<option value="staff">All staff</option><option value="students">Students &amp; guardians</option><option value="everyone">Everyone</option></select></label></div>
<div class="row">@if($super)<label class="f" style="flex:1">Institutions<select id="a_type"><option value="">All types</option><option value="school">Schools</option><option value="college">Colleges</option><option value="tuition">Tuition centres</option></select></label>@endif
<label class="f" style="flex:1">Show until (optional)<input id="a_exp" type="date" min="{{ today()->toDateString() }}"></label></div>
<label><input type="checkbox" id="a_pin"> 📌 Pin to the top</label>
<div id="mStaff" style="margin-top:8px"><label><input type="checkbox" id="a_email"> Also email the staff</label></div>
<div id="mStu" style="margin-top:8px"><label><input type="checkbox" id="a_msg"> Also message students / guardians now</label>
<div class="row" id="chs" hidden>@foreach($chs as $c)<label><input type="checkbox" class="ach" value="{{ $c }}" @checked($c !== 'sms')> {{ ucfirst($c) }}</label>@endforeach</div></div>
<p class="chip" id="pv" style="margin-top:12px"></p>
<div class="row"><button id="aSave">Post announcement</button><button class="alt" onclick="this.closest('dialog').close()">Cancel</button></div></dialog>

@push('js')<script>
const COUNTS=@json($counts),SUPER=@json($super);
function pv(){const c=COUNTS[SUPER?($('#a_type').val()||'all'):'all']||{admins:0,staff:0,students:0},a=$('#a_aud').val();let st=0,sd=0;
 if(a=='admins')st=c.admins;if(a=='staff'||a=='everyone')st=c.staff;if(a=='students'||a=='everyone')sd=c.students;
 $('#mStaff').toggle(a!='students');$('#mStu').toggle(a=='students'||a=='everyone');
 $('#pv').text('In-app for '+st+' staff'+(sd?' · visible to '+sd+' student(s) on the portal':''));return {st,sd}}
$('#a_aud,#a_type').on('change',pv);$('#a_msg').change(function(){$('#chs').prop('hidden',!this.checked)});
$('#aNew').click(()=>{pv();$('#aDlg')[0].showModal()});
$('#aSave').click(async()=>{const n=pv(),msg=$('#a_msg').is(':checked')&&$('#mStu').is(':visible');
 if(msg&&!(await confirmAction('Message '+n.sd+' student(s)/guardian(s) now? This cannot be undone.')))return;
 post('/announcements',{title:$('#a_title').val(),body:$('#a_body').val(),type:$('#a_kind').val(),audience:$('#a_aud').val(),institution_type:SUPER?$('#a_type').val():'',expires_on:$('#a_exp').val(),
  pinned:$('#a_pin').is(':checked')?1:0,email_staff:$('#a_email').is(':checked')&&$('#mStaff').is(':visible')?1:0,message_students:msg?1:0,channels:$('.ach:checked').map((i,e)=>e.value).get()},()=>setTimeout(()=>location.reload(),900))});
$('.delA').click(async function(){if(await confirmAction('Delete this announcement?'))post('/announcements/'+$(this).data('id')+'/delete',{},()=>setTimeout(()=>location.reload(),500))});
</script>@endpush
@endif
@endsection
