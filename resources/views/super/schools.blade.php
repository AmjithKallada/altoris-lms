@extends('layouts.app')
@section('content')
<section class="platform-heading">
  <div><div class="section-kicker">PLATFORM DIRECTORY</div><h2>Schools</h2><p class="sub">Search and manage institutions, access and billing.</p></div>
  <button type="button" id="newSchool"><svg class="i"><use href="#i-plus"/></svg> New school</button>
</section>
<form method="get" action="/super/schools" class="card directory-filters">
  <label class="f">Search name or admin email<input name="q" value="{{ request('q') }}" maxlength="120" placeholder="Search schools"></label>
  <label class="f">Status<select name="status"><option value="">All statuses</option>@foreach(['active','expired','suspended','renewing'] as $v)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $v === 'renewing' ? 'Renewing in 30 days' : ucfirst($v) }}</option>@endforeach</select></label>
  <label class="f">Institution type<select name="type"><option value="">All types</option>@foreach(['school','college','tuition'] as $v)<option value="{{ $v }}" @selected(request('type') === $v)>{{ ucfirst($v) }}</option>@endforeach</select></label>
  <label class="f">Package<select name="package"><option value="">All packages</option>@foreach($packages as $p)<option value="{{ $p->id }}" @selected(request('package') == $p->id)>{{ $p->name }}</option>@endforeach</select></label>
  <label class="f">Sort<select name="sort"><option value="newest" @selected(request('sort', 'newest') === 'newest')>Newest first</option><option value="name" @selected(request('sort') === 'name')>Name</option></select></label>
  <div class="filter-actions"><button>Apply filters</button><a class="btn alt" href="/super/schools">Reset</a></div>
</form>
<div class="card platform-table-wrap">
  <div class="directory-count">Showing {{ $schools->firstItem() ?? 0 }}–{{ $schools->lastItem() ?? 0 }} of {{ number_format($schools->total()) }} schools</div>
  @include('super._table', ['rows' => $schools, 'manage' => true])
  <nav class="directory-pages" aria-label="School pages">
    @if($schools->previousPageUrl())<a class="btn alt" href="{{ $schools->previousPageUrl() }}">← Previous</a>@endif
    <span>Page {{ $schools->currentPage() }} of {{ $schools->lastPage() }}</span>
    @if($schools->nextPageUrl())<a class="btn alt" href="{{ $schools->nextPageUrl() }}">Next →</a>@endif
  </nav>
</div>
<dialog id="schoolManage">
  <h3 id="manageTitle">Manage school</h3>
  <form id="manageForm">
    <label class="f">Package<select id="managePackage"><option value="">No package</option>@foreach($packages as $p)<option value="{{ $p->id }}">{{ $p->name }}{{ $p->active ? '' : ' (hidden)' }}</option>@endforeach</select></label>
    <label class="f">Custom price ₹<input id="managePrice" type="number" min="0" step="0.01" placeholder="Use package price"></label>
    <label class="f">Expires on<input id="manageExpires" type="date"></label>
    <div class="row"><button>Save changes</button><button type="button" class="alt" data-close>Cancel</button></div>
  </form>
  <div class="manage-access">
    <form id="enterSchool" method="post">@csrf<button class="alt">Enter school</button></form>
    <button type="button" id="toggleSchool" class="danger">Suspend</button>
  </div>
</dialog>
<dialog id="newSchoolDialog">
  <h3>New school</h3>
  <form id="newSchoolForm">
    <label class="f">Institution type<select name="type"><option value="school">School</option><option value="college">College / University</option><option value="tuition">Tuition / Coaching centre</option></select></label>
    <label class="f">Institute name<input name="school" required maxlength="120"></label>
    <label class="f">Admin name<input name="name" required></label>
    <label class="f">Admin email<input name="email" type="email" required></label>
    <label class="f">Admin password<input name="password" type="password" minlength="8" required autocomplete="new-password"></label>
    <label class="f">Package<select name="package_id"><option value="">No package</option>@foreach($packages as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
    <label class="f">Expires on<input name="expires_on" type="date"></label>
    <div class="row"><button>Create school</button><button type="button" class="alt" data-close>Cancel</button></div>
  </form>
</dialog>
@push('js')<script>
let selectedSchool;
const schoolDialog=document.getElementById('schoolManage');
document.querySelectorAll('.manage-school').forEach(button=>button.addEventListener('click',()=>{
  const d=button.dataset; selectedSchool=d.id;
  document.getElementById('manageTitle').textContent=d.name;
  document.getElementById('managePackage').value=d.package;
  document.getElementById('managePrice').value=d.price;
  document.getElementById('manageExpires').value=d.expires;
  document.getElementById('enterSchool').action='/super/schools/'+d.id+'/enter';
  const toggle=document.getElementById('toggleSchool');
  toggle.dataset.on=d.active==='1'?'0':'1';
  toggle.textContent=d.active==='1'?'Suspend':'Activate';
  schoolDialog.showModal();
}));
const refreshDirectory=()=>location.reload();
document.getElementById('manageForm').addEventListener('submit',e=>{
  e.preventDefault();
  post('/super/schools/'+selectedSchool,{package_id:document.getElementById('managePackage').value,
    custom_price:document.getElementById('managePrice').value,expires_on:document.getElementById('manageExpires').value},refreshDirectory);
});
document.getElementById('toggleSchool').addEventListener('click',e=>{
  const active=Number(e.currentTarget.dataset.on);
  if(active) {
    post('/super/schools/'+selectedSchool,{active},refreshDirectory);
  } else {
    confirmAction('Suspend this school? Its users will be logged out.')
      .then(confirmed=>{if(confirmed)post('/super/schools/'+selectedSchool,{active},refreshDirectory)});
  }
});
document.getElementById('newSchool').addEventListener('click',()=>document.getElementById('newSchoolDialog').showModal());
document.getElementById('newSchoolForm').addEventListener('submit',e=>{
  e.preventDefault(); post('/super/schools',Object.fromEntries(new FormData(e.currentTarget)),refreshDirectory);
});
document.querySelectorAll('[data-close]').forEach(b=>b.addEventListener('click',()=>b.closest('dialog').close()));
</script>@endpush
@endsection
