@extends('company.layout')
@section('title', 'Support records')
@section('content')
<div class="co-heading"><div><div class="kicker">SUPPORT</div><h1>Feedback &amp; enquiries</h1><p>Track institution and class feedback, requests and responses.</p></div></div>
@if($canManage)
<details class="panel" @if($errors->any() && old('subject') !== null) open @endif><summary>Log feedback</summary>
<form class="edit-form" method="post" action="/company/support">@csrf
  @include('company._picker')
  <label>Class (optional)<select name="classroom_id" id="feedbackClass"><option value="">Institution wide</option></select></label>
  <label>Find class<input id="feedbackClassQuery" type="search" placeholder="Search classes after selecting an institution"></label>
  <small id="feedbackClassStatus" aria-live="polite"></small>
  <label>Record type<select name="type">@foreach($types as $key => $label)<option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>@endforeach</select></label>
  <label>Subject<input name="subject" maxlength="160" value="{{ old('subject') }}" required></label>
  <label>Details<textarea name="details" maxlength="5000" required>{{ old('details') }}</textarea></label>
  <button class="primary">Log feedback</button>
</form></details>
@endif
<form class="panel filter" method="get">
  <label>Type<select name="type"><option value="">All types</option>@foreach($types as $v => $label)<option value="{{ $v }}" @selected(request('type') === $v)>{{ $label }}</option>@endforeach</select></label>
  <label>Status<select name="status"><option value="">All statuses</option>@foreach(['unresolved','open','in_progress','resolved'] as $v)<option value="{{ $v }}" @selected(request('status') === $v)>{{ ucfirst(str_replace('_',' ',$v)) }}</option>@endforeach</select></label>
  <button class="primary">Filter</button><a class="secondary" href="/company/support">Reset</a>
</form>
<div class="panel">
@forelse($tickets as $t)
<article class="ticket"><div><span class="tag">{{ $types[$t->type] ?? ucfirst($t->type) }}</span> <span class="tag">{{ ucfirst(str_replace('_',' ',$t->status)) }}</span>
  <h3>{{ $t->subject }}</h3><small>{{ $t->school->name }} · {{ $t->classroom?->name ?? 'Institution wide' }} · #{{ $t->id }} · {{ $t->created_at->format('d M Y') }} · {{ $t->creator->name ?? 'Former user' }}</small>
  <p class="ticket-details">{{ $t->details }}</p></div>
  @foreach($t->replies as $reply)<div class="activity"><small>{{ $reply->author->name ?? 'Former employee' }} · {{ $reply->created_at->format('d M Y H:i') }}</small><p class="ticket-details">{{ $reply->body }}</p></div>@endforeach
  @if($t->first_response_at)<small>First response {{ $t->created_at->diffForHumans($t->first_response_at, true) }} after logging</small>@endif
  @if($t->upgrade_approved_at)
    <p>{{ $t->upgrade_applied_at ? 'Upgrade applied' : 'Upgrade scheduled' }} · {{ $t->upgrade_effective_on?->format('d M Y') }}</p>
  @elseif($t->type === 'service_enquiry' && str_starts_with($t->subject, 'Package change request: ') && $t->status !== 'resolved' && $upgradePackages->isNotEmpty())
    <form method="post" action="/company/support/{{ $t->id }}/approve-upgrade" class="edit-form">
      @csrf
      <label>Package to approve
        <select name="package_id" required>
          <option value="">Select package</option>
          @foreach($upgradePackages as $package)
            @if(!$t->requested_package_id || $t->requested_package_id == $package->id)
              <option value="{{ $package->id }}" @selected($t->requested_package_id == $package->id)>{{ $package->name }}</option>
            @endif
          @endforeach
        </select>
      </label>
      <small>Next payment date · {{ $t->school->expires_on && $t->school->expires_on->gt(today()) ? $t->school->expires_on->format('d M Y') : 'Today' }}. The new term starts on this date and uses the package price.</small>
      <button class="primary">Approve for next payment date</button>
    </form>
  @endif
  @if($canManage)<details><summary>Log response</summary>
    <form method="post" action="/company/support/{{ $t->id }}/reply" class="edit-form">@csrf
      <label>Response template<select data-response-template><option value="">Write a response</option>
        @foreach($responses as $response)<option value="{{ $response }}">{{ \Illuminate\Support\Str::limit($response, 64) }}</option>@endforeach
      </select></label>
      <label>Response<textarea name="body" required maxlength="5000"></textarea></label><button class="secondary">Save response</button>
    </form>
  </details>@endif
  @if($canManage && !$t->upgrade_approved_at)<form method="post" action="/company/support/{{ $t->id }}" class="ticket-status">@csrf
    <label>Status<select name="status">@foreach(['open','in_progress','resolved'] as $v)<option value="{{ $v }}" @selected($t->status === $v)>{{ ucfirst(str_replace('_',' ',$v)) }}</option>@endforeach</select></label>
    <button class="secondary">Update</button>
  </form>@endif
</article>
@empty<p class="muted">No feedback records found.</p>@endforelse
@include('company._pages', ['items' => $tickets])
</div>
@endsection
@push('scripts')<script>
document.querySelectorAll('[data-response-template]').forEach(select=>select.addEventListener('change',()=>{
  if(select.value) select.closest('form').querySelector('textarea').value=select.value;
}));
(() => {
  const school=document.querySelector('.school-select'), classes=document.getElementById('feedbackClass');
  if(!school || !classes) return;
  const query=document.getElementById('feedbackClassQuery'), status=document.getElementById('feedbackClassStatus');
  let controller, timer, initial=@json(old('classroom_id'));
  async function load() {
    if(controller) controller.abort();
    classes.replaceChildren(new Option('Institution wide',''));
    if(!school.value) { status.textContent='Select an institution first.'; return; }
    controller=new AbortController(); status.textContent='Loading classes…';
    try {
      const r=await fetch('/company/class-search?school_id='+encodeURIComponent(school.value)+'&q='+encodeURIComponent(query.value),{signal:controller.signal,headers:{Accept:'application/json'}});
      if(!r.ok) throw new Error();
      const rows=await r.json();
      rows.forEach(c=>classes.add(new Option(c.name,c.id,false,String(c.id)===String(initial))));
      initial=null; status.textContent=rows.length===50?'First 50 classes. Search to narrow results.':rows.length+' classes';
    } catch(e) { if(e.name!=='AbortError') status.textContent='Unable to load classes. Try again.'; }
  }
  school.addEventListener('change',()=>{initial=null;query.value='';load()});
  query.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(load,250)});
  load();
})();
</script>@endpush
