<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf" content="{{ csrf_token() }}">
@php
  $u = auth()->user();
  $__un = \App\Support\Ann::unreadCount($u);
  $schoolBrand = !in_array($u->role, ['superadmin', 'company_staff'], true) && $u->school_id
      ? \App\Models\School::find($u->school_id) : null;
  $sc = $schoolBrand ?? new \App\Models\School(['name' => 'ALTIORA Platform']);
@endphp
<title>{{ $u->role === 'superadmin' ? 'ALTIORA Platform' : $sc->name.' · ALTIORA' }}</title>
@include('partials.favicon')

<link rel="stylesheet" href="/css/app.css?v=11">
<link rel="stylesheet" href="/css/studio-cms.css?v=1">
<link rel="stylesheet" href="/css/responsive-cms.css?v=6">
<link rel="stylesheet" href="/css/platform.css?v=6">
<link rel="stylesheet" href="/css/calendar.css?v=1">
<script>try{if(localStorage.getItem('sb')==='min')document.documentElement.dataset.sb='min'}catch(e){}</script>
@include('partials.theme-head')
@if($schoolBrand)
  @include('partials.school-brand', ['school' => $schoolBrand])
@endif
@stack('styles')</head><body class="workspace {{ $schoolBrand ? 'school-branded' : '' }}">
<svg style="display:none">
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><path d="M3 6h18M3 12h18M3 18h18"/></symbol>
<symbol id="i-chev" viewBox="0 0 24 24"><path d="m15 5-7 7 7 7"/></symbol>
<symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></symbol>
<symbol id="i-class" viewBox="0 0 24 24"><path d="M4 4h12a4 4 0 0 1 4 4v12H8a4 4 0 0 1-4-4z"/><path d="M8 20V8"/></symbol>
<symbol id="i-rupee" viewBox="0 0 24 24"><path d="M6 4h12M6 9h12M6 4c6 0 8 2 8 5s-2 5-8 5l8 6"/></symbol>
<symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-4 3-6 7-6s7 2 7 6"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c3 0 5 2 5 5"/></symbol>
<symbol id="i-gear" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9L7 7M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M5 12l5 5 9-10"/></symbol>
<symbol id="i-cal" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></symbol>
<symbol id="i-trophy" viewBox="0 0 24 24"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0zM7 6H4v1a3 3 0 0 0 3 3M17 6h3v1a3 3 0 0 1-3 3"/></symbol>
<symbol id="i-note" viewBox="0 0 24 24"><path d="M5 3h10l4 4v14H5zM14 3v5h5M8 13h8M8 17h6"/></symbol>
<symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3l10 18H2zM12 10v5M12 18v.5"/></symbol>
<symbol id="i-star" viewBox="0 0 24 24"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/></symbol>
<symbol id="i-share" viewBox="0 0 24 24"><path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7M16 6l-4-4-4 4M12 2v13"/></symbol>
<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="i-altiora" viewBox="0 0 24 24"><path d="M6 17l6-6 6 6M6 10l6-6 6 6"/></symbol>
<symbol id="i-bell" viewBox="0 0 24 24"><path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/></symbol>
<symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5V3h4M16 17l5-5-5-7M21 12H9"/></symbol>
<symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z"/></symbol></svg>@php
$L = fn($k) => \App\Support\Lbl::t($k);
  if ($u->role === 'superadmin') {
    $groups = [['Platform', [['/super', 'Dashboard', 'home', 'super'], ['/super/schools', 'Schools', 'class', 'super/schools*'], ['/super/packages', 'Packages', 'rupee', 'super/packages*'], ['/super/upgrades', 'Upgrade requests', 'note', 'super/upgrades*'], ['/company/leads', 'Sales leads', 'users', 'company/leads*'], ['/super/website', 'Website content', 'note', 'super/website*'], ['/announcements', 'Announcements', 'bell', 'announcements*']]]];
} elseif ($u->role === 'teacher') {
  $groups = [['My workspace', [['/classes', $L('classes'), 'class', 'classes*']]]];
} else {
  $manage = [];
  if ($u->role !== 'accountant') $manage[] = ['/classes', $L('classes'), 'class', 'classes*'];
  if (in_array($u->role, ['admin', 'accountant'])) $manage[] = ['/fees', 'Fees & Payments', 'rupee', 'fees*'];
  if ($u->isAdmin()) $manage[] = ['/teachers', 'Staff & Roles', 'users', 'teachers*'];
  if ($u->isAdmin()) $manage[] = ['/courses', 'Courses & Subjects', 'class', 'courses*'];
  if ($u->isAdmin()) $manage[] = ['/feedback', 'Feedback & Support', 'note', 'feedback*'];
  if ($u->isAdmin()) $manage[] = ['/assistant', 'Automation Studio', 'star', 'assistant*'];
  $groups = [['Overview', [['/dashboard', 'Dashboard', 'home', 'dashboard'], ['/announcements', 'News', 'bell', 'announcements*']]]];
  if ($manage) $groups[] = ['Manage', $manage];
  if ($u->isAdmin()) $groups[] = ['System', [['/settings', 'Settings', 'gear', 'settings'], ['/licence', 'Licence & package', 'rupee', 'licence']]];
}
$pages = collect($groups)->flatMap(fn($g) => $g[1])->map(fn($i) => ['t' => $i[1], 'u' => $i[0], 'i' => $i[2]])->values();
$pk = $u->isAdmin() ? $sc->package : null; $used = $pk ? \App\Models\Student::count() : 0;
$left = $sc->expires_on ? (int) today()->diffInDays($sc->expires_on, false) : null;
@endphp
<aside class="sb" id="sb">
<button class="sb-min" id="sbMin" title="Collapse menu"><svg class="i"><use href="#i-chev"/></svg></button>
<div class="sb-top"><div class="logo">@if($sc->emblem)<img src="{{ $sc->emblem }}" alt="">@elseif($u->role === 'superadmin')<svg class="i" style="width:26px;height:26px"><use href="#i-altiora"/></svg>@else{{ mb_strtoupper(mb_substr($sc->name, 0, 1)) }}@endif</div>
<div class="sb-name"><b>{{ $u->role === 'superadmin' ? 'ALTIORA' : $sc->name }}</b><small>{{ $u->role === 'superadmin' ? 'PLATFORM' : 'ALTIORA' }}</small></div></div>
<nav class="sb-nav">@foreach($groups as $g)<div class="sb-sec">{{ $g[0] }}</div>
@foreach($g[1] as $it)<a href="{{ $it[0] }}" class="{{ request()->is($it[3]) ? 'on' : '' }}" title="{{ $it[1] }}"><svg class="i"><use href="#i-{{ $it[2] }}"/></svg><span class="lbl">{{ $it[1] }}</span>@if($it[3] === 'announcements*')<span class="nb" id="railN" @if(!$__un) hidden @endif>{{ $__un }}</span>@endif</a>
@endforeach
@endforeach</nav>
@if($u->isAdmin() && $schoolBrand)
<div class="sb-card school-plan-card">
  <b>{{ $pk ? $pk->name.' plan' : 'No package assigned' }}</b>
  @if($pk?->student_limit)
    <div class="bar"><i style="width:{{ min(100, round($used * 100 / $pk->student_limit)) }}%"></i></div>
    <div>{{ $used }} of {{ $pk->student_limit }} students</div>
  @elseif($pk)
    <div>{{ $used }} students · unlimited</div>
  @endif
  @if($left !== null)
    <div class="plan-expiry">{{ $left < 0 ? 'Licence expired' : ($left === 0 ? 'Expires today' : $left.' day'.($left === 1 ? '' : 's').' remaining') }}</div>
    <div>Expires {{ $sc->expires_on->format('d M Y') }}</div>
  @else
    <div class="plan-expiry">No expiry date set</div>
  @endif
  <div style="margin-top:6px"><a href="/licence">Manage package →</a></div>
</div>
@endif
</aside>
<div id="sbBk"></div>
<div class="main2">
<header class="tb"><button class="ib hm" id="hm" title="Menu"><svg class="i"><use href="#i-menu"/></svg></button>
<button class="srch" id="srch" type="button"><svg class="i"><use href="#i-search"/></svg><span>Search students, {{ mb_strtolower($L('classes')) }}, pages…</span><kbd>Ctrl K</kbd></button>
<span class="sp"></span><span class="dt">{{ now()->format('D, d M Y') }}</span>
@if(!in_array($u->role, ['superadmin', 'teacher']))<div class="bellwrap"><button class="ib" id="bellBtn" title="Announcements"><svg class="i"><use href="#i-bell"/></svg><span class="nb" id="bellN" @if(!$__un) hidden @endif>{{ $__un }}</span></button>
<div id="bellMenu" class="menu" hidden><div class="mh"><b>Announcements</b><a href="#" id="markAnnouncementsRead">Mark all read</a></div><div id="bellList"></div><a class="mf" href="/announcements">View all →</a></div></div>@endif

@include('partials.theme-toggle')
<div class="pfwrap"><button class="pf" id="pfBtn">@include('partials.avatar', ['n' => $u->name, 'ini' => 1])<b>{{ explode(' ', $u->name)[0] }}</b></button>
<div class="menu sm2" id="pfMenu" hidden><div class="mh"><div><b>{{ $u->name }}</b><div class="mut" style="font-size:12.5px">{{ ucfirst($u->role) }}</div></div></div>
@if($u->isAdmin())<a class="mi" href="/settings"><svg class="i"><use href="#i-gear"/></svg>Settings</a>@endif
<form method="post" action="/logout">@csrf<button><svg class="i"><use href="#i-logout"/></svg>Log out</button></form></div></div></header>
@if(session('impersonator'))<div style="background:#f59e0b;color:#422006;padding:9px clamp(16px,3vw,40px);font-weight:800;display:flex;gap:12px;align-items:center;flex-wrap:wrap">Viewing {{ $sc->name }} as {{ $u->name }}
<form method="post" action="/super/stop" style="margin:0">@csrf<button class="sm" style="background:#422006">Return to super admin</button></form></div>@endif
<main>
<div class="validation-summary" data-validation-summary role="alert" hidden><strong>Please fix the following errors</strong><ul></ul></div>
@if(session('ok'))<div class="form-success" role="status">{{ session('ok') }}</div>@endif
@yield('content')<footer class="pwr">Powered by <b>{{ \App\Support\Brand::NAME }}</b> · {{ \App\Support\Brand::MODERN }}</footer></main></div>
<dialog id="cmd"><div class="cm-in"><svg class="i"><use href="#i-search"/></svg><input id="cmQ" placeholder="Search students, {{ mb_strtolower($L('classes')) }} or jump to a page…" autocomplete="off"><kbd class="chip">Esc</kbd></div>
<div id="cmRes"></div><div class="cm-ft"><span>↑↓ navigate</span><span>↵ open</span><span>Esc close</span></div></dialog>
<div id="toasts" popover="manual"></div>
<dialog id="confirmDialog" class="confirm-dialog" aria-labelledby="confirmTitle" aria-describedby="confirmMessage">
<h3 id="confirmTitle">Confirm action</h3>
<p id="confirmMessage"></p>
<div class="row"><button type="button" class="alt" id="confirmCancel">Cancel</button><button type="button" id="confirmAccept">Confirm</button></div>
</dialog>
<script src="/jquery.min.js"></script>
<script>
// Toasts live in the browser's top layer, so they stay readable above open dialogs.
function toast(m,e,ms){const box=document.getElementById('toasts');
 try{if(box.showPopover){if(box.matches(':popover-open'))box.hidePopover();box.showPopover()}}catch(x){}
 const t=$('<div class="toast'+(e?' er':'')+'">').text(m).appendTo(box);
 setTimeout(()=>t.fadeOut(300,()=>{t.remove();if(!box.children.length){try{box.hidePopover()}catch(x){}}}),ms||3800)}
const confirmDialog=document.getElementById('confirmDialog');
let confirmResult=null;
function confirmAction(message){
 return new Promise(resolve=>{
  if(confirmResult)finishConfirmation(false);
  document.getElementById('confirmMessage').textContent=message;
  confirmResult=resolve;confirmDialog.showModal();
 });
}
function finishConfirmation(accepted){
 if(!confirmResult)return;
 const resolve=confirmResult;confirmResult=null;confirmDialog.close();resolve(accepted);
}
function confirmForm(event,message){
 event.preventDefault();
 const form=event.currentTarget;
 confirmAction(message).then(accepted=>{if(accepted)form.submit()});
 return false;
}
document.getElementById('confirmAccept').addEventListener('click',()=>finishConfirmation(true));
document.getElementById('confirmCancel').addEventListener('click',()=>finishConfirmation(false));
confirmDialog.addEventListener('cancel',event=>{event.preventDefault();finishConfirmation(false)});
confirmDialog.addEventListener('click',event=>{if(event.target===confirmDialog)finishConfirmation(false)});
const pendingPosts=new Set();
function post(u,d,cb,onValidationErrors){
 if(pendingPosts.has(u))return;
 pendingPosts.add(u);
 return $.ajax({url:u,method:'POST',data:d,dataType:'json',headers:{'X-CSRF-TOKEN':$('meta[name=csrf]').attr('content'),'Accept':'application/json'}})
 .done(r=>{document.querySelectorAll('dialog[open]').forEach(x=>x.close());
  const m=r.msg||'Done';toast(m);if(r.warn)toast('⚠️ '+r.warn,true,9000);
  try{sessionStorage.setItem('flash',JSON.stringify({m:m,w:r.warn||'',t:Date.now()}))}catch(e){}
  cb&&cb(r)})
 .fail(x=>{const er=x.responseJSON?.errors;
  if(er&&onValidationErrors){onValidationErrors(er);return}
  if(er&&window.displayValidationErrors&&window.displayValidationErrors(er))return;
  const fallback=x.status===419?'Your session expired. Refresh the page and sign in again.':x.status===401?'Please sign in again.':x.status===0?'Connection failed. Check your connection and try again.':('Request failed ('+x.status+').');
  toast(er?Object.values(er).flat()[0]:(x.responseJSON?.message||fallback),true,6000)})
 .always(()=>pendingPosts.delete(u));}
// show the result again after a page reload (the toast would otherwise vanish with the old page)
try{const f=JSON.parse(sessionStorage.getItem('flash')||'null');sessionStorage.removeItem('flash');
 if(f&&Date.now()-f.t<6000){toast(f.m);if(f.w)toast('⚠️ '+f.w,true,9000)}}catch(e){}
function confetti(){for(let i=0;i<70;i++){const c=$('<i class="cf">').css({left:Math.random()*100+'vw',background:'hsl('+Math.random()*360+' 85% 60%)',animationDelay:Math.random()*.5+'s'}).appendTo('body');setTimeout(()=>c.remove(),2800)}}
$('[data-count]').each(function(){const el=$(this),to=+el.data('count'),pre=el.data('pre')||'',suf=el.data('suf')||'';let s=null;
 (function f(t){s=s||t;const p=Math.min((t-s)/900,1),e=1-Math.pow(1-p,3);el.text(pre+Math.round(to*e).toLocaleString('en-IN')+suf);if(p<1)requestAnimationFrame(f)})(performance.now())});
</script>
@if(!in_array($u->role, ['superadmin', 'teacher']))<script>
(function(){
 const KEY='annSeen'+@json($u->id),ICON={info:'📢',important:'⚠️',maintenance:'🛠️'};let seen=[];
 try{seen=JSON.parse(localStorage.getItem(KEY)||'[]')}catch(e){}
 function render(d){
  $('#bellN,#railN').text(d.count).prop('hidden',!d.count);
  const $l=$('#bellList').empty();
  if(!d.items.length)$l.append($('<div>').addClass('mut').css('padding','14px').text("You're all caught up 🎉"));
  d.items.forEach(i=>$l.append($('<a class="mi" href="/announcements">').append($('<span>').text(ICON[i.type]||'📢'),$('<div>').append($('<b>').text(i.title),$('<small>').text(i.from+' · '+i.when)))));
  d.items.filter(i=>!seen.includes(i.id)).slice(0,2).forEach(i=>toast((ICON[i.type]||'📢')+' New announcement: '+i.title));
  d.items.forEach(i=>{if(!seen.includes(i.id))seen.push(i.id)});
  try{localStorage.setItem(KEY,JSON.stringify(seen.slice(-100)))}catch(e){}
 }
 const poll=()=>$.getJSON('/announcements/poll').done(render);
 poll();setInterval(poll,60000);
 $('#bellBtn').click(e=>{e.stopPropagation();$('#bellMenu').prop('hidden',(i,v)=>!v)});
 $(document).click(e=>{if(!$(e.target).closest('.bellwrap').length)$('#bellMenu').prop('hidden',true)});
 $('#markAnnouncementsRead').click(e=>{e.preventDefault();post('/announcements/read-all',{},poll)});
})();
</script>@endif
<script>
// sidebar: collapse (desktop) / drawer (mobile)
$('#sbMin').click(()=>{const d=document.documentElement,m=d.dataset.sb==='min';if(m)delete d.dataset.sb;else d.dataset.sb='min';try{localStorage.setItem('sb',m?'':'min')}catch(e){}});
$('#hm').click(()=>{$('#sb').addClass('open');$('#sbBk').addClass('on')});$('#sbBk').click(()=>{$('#sb').removeClass('open');$('#sbBk').removeClass('on')});
// profile menu
$('#pfBtn').click(e=>{e.stopPropagation();$('#pfMenu').prop('hidden',(i,v)=>!v)});$(document).click(e=>{if(!$(e.target).closest('.pfwrap').length)$('#pfMenu').prop('hidden',true)});
// command palette (Ctrl/Cmd+K or "/")
(function(){
 const PAGES=@json($pages),ME=@json($u->role),cmd=document.getElementById('cmd');let items=[],cur=0,tm,request;
 const ico=n=>$('<svg class="i"><use href="#i-'+n+'"/></svg>');
 function draw(groups){const $r=$('#cmRes').empty();items=[];
  groups.forEach(g=>{if(!g.rows.length)return;$r.append($('<div class="cm-g">').text(g.t));
   g.rows.forEach(x=>{const a=$('<a class="cm-i">').attr('href',x.u).append(x.av?$('<span class="av">').text(x.av):ico(x.i||'arrow'),$('<span>').text(x.t));if(x.s)a.append($('<small>').text(x.s));$r.append(a);items.push(a)})});
  if(!items.length)$r.append($('<div class="empty">').text('No results'));cur=0;mark()}
 const mark=()=>items.forEach((a,i)=>a.toggleClass('on',i===cur));
 function pages(q){return PAGES.filter(p=>!q||p.t.toLowerCase().includes(q.toLowerCase()))}
 function run(q){q=q.trim();if(request)request.abort();if(q.length<2){draw([{t:'Jump to',rows:pages(q)}]);return}
  request=$.getJSON('/search',{q:q}).done(d=>draw([{t:'Pages',rows:pages(q)},{t:'Classes',rows:d.classes},{t:'Students',rows:d.students}]))
   .fail((x,s)=>{if(s!=='abort')draw([{t:'Pages',rows:pages(q)}])})}
 function open(){if(!cmd.open)cmd.showModal();$('#cmQ').val('').focus();run('')}
 $('#srch').click(open);
 $(document).on('keydown',e=>{const k=e.key.toLowerCase();if((e.ctrlKey||e.metaKey)&&k==='k'){e.preventDefault();open()}
  else if(k==='/'&&!/input|textarea|select/i.test(e.target.tagName)&&!cmd.open){e.preventDefault();open()}});
 $('#cmQ').on('input',function(){clearTimeout(tm);const v=this.value;tm=setTimeout(()=>run(v),150)}).on('keydown',e=>{
  if(e.key==='ArrowDown'){e.preventDefault();cur=Math.min(cur+1,items.length-1);mark();items[cur]&&items[cur][0].scrollIntoView({block:'nearest'})}
  else if(e.key==='ArrowUp'){e.preventDefault();cur=Math.max(cur-1,0);mark();items[cur]&&items[cur][0].scrollIntoView({block:'nearest'})}
  else if(e.key==='Enter'&&items[cur]){e.preventDefault();location=items[cur].attr('href')}});
 $(cmd).on('click',e=>{if(e.target===cmd)cmd.close()});
})();
</script>
<script>
// Keep each caption together so wrapped labels and help text occupy separate rows.
document.querySelectorAll('label.f').forEach(label=>{
  const control=Array.from(label.children).find(el=>el.matches('input:not([type="checkbox"]):not([type="radio"]),select,textarea'));
  if(!control)return;
  const before=[]; for(let node=label.firstChild;node && node!==control;node=node.nextSibling)before.push(node);
  if(!before.length)return;
  const caption=document.createElement('span'); caption.className='field-caption';
  label.insertBefore(caption,control); before.forEach(node=>caption.appendChild(node));
  label.classList.add('field-aligned');
});
</script>
<script src="/js/calendar-view.js?v=2" defer></script>
@stack('js')
</body></html>
