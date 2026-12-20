@extends('layouts.app')
@section('content')
<div class="row"><div style="margin-right:auto"><h2>Packages</h2><p class="sub" style="margin:0">Create plans priced per student or at a flat rate. Assign them to schools on the Schools page.</p></div>
<button id="pNew"><svg class="i"><use href="#i-plus"/></svg> New package</button></div>
<div class="package-toolbar">
  <span>{{ $packages->count() }} packages</span>
  <div class="package-switch" role="group" aria-label="Package view">
    <button type="button" class="alt sm" data-package-view="cards" aria-pressed="true">Cards</button>
    <button type="button" class="alt sm" data-package-view="table" aria-pressed="false">Table</button>
  </div>
</div>
<div class="package-grid" id="packageCards">
@forelse($packages as $p)
  <article class="card package-card">
    <div class="package-card-head"><h3>{{ $p->name }}</h3><span class="chip {{ $p->pricing === 'flat' ? '' : 'ok' }}">{{ $p->kindLabel() }}</span></div>
    <div class="package-price">{{ $p->summary() }}</div>
    <p class="package-description">{{ $p->description ?: 'No description' }}</p>
    <div class="package-tags"><span class="chip">{{ $p->student_limit ? 'Up to '.$p->student_limit.' students' : 'Unlimited students' }}</span><span class="chip">{{ $p->schools_count }} school(s)</span>@unless($p->active)<span class="chip warn">Hidden</span>@endunless</div>
    <footer class="package-actions">@include('super._package-actions')</footer>
  </article>
@empty
  <div class="card">No packages yet. Create a package to get started.</div>
@endforelse
</div>
<div class="card package-table-wrap" id="packageTable" hidden>
  <div class="package-table-scroll"><table class="package-table">
    <thead><tr><th>Package</th><th>Price</th><th>Student limit</th><th>Schools</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>@forelse($packages as $p)
      <tr><td><strong>{{ $p->name }}</strong><small>{{ $p->description }}</small></td><td>{{ $p->summary() }}</td><td>{{ $p->student_limit ?: 'Unlimited' }}</td><td>{{ $p->schools_count }}</td><td>{{ $p->active ? 'Available' : 'Hidden' }}</td><td><div class="package-actions">@include('super._package-actions')</div></td></tr>
    @empty<tr><td colspan="6">No packages yet.</td></tr>@endforelse</tbody>
  </table></div>
</div>

<dialog id="pDlg"><h3 id="pT">New package</h3><input type="hidden" id="p_id">
<label class="f">Name<input id="p_name" placeholder="Standard"></label><label class="f">Description<input id="p_desc" maxlength="200"></label>
<div class="row"><label class="f" style="flex:1">Pricing<select id="p_pricing"><option value="flat">Flat price</option><option value="per_student">Per student</option><option value="custom">Custom quote</option></select></label>
<label class="f" style="flex:1">Billing<select id="p_period"><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select></label></div>
<div class="row" id="priceRow"><label class="f" style="flex:1"><span id="priceLbl">Price (₹)</span><input id="p_price" type="number" min="0" step="0.01"></label>
<label class="f pmin" style="flex:1">Minimum charge (₹)<input id="p_min" type="number" min="0" step="0.01"></label></div>
<label class="f">Student limit (blank = unlimited)<input id="p_cap" type="number" min="1"></label>
<label><input type="checkbox" id="p_active" checked> Active (available to assign)</label>
<p class="chip" id="pv" style="margin-top:12px"></p>
<div class="row"><button id="pSave">Save package</button><button class="alt" onclick="this.closest('dialog').close()">Cancel</button></div></dialog>

@push('js')<script>
const fmt=n=>'₹'+Math.round(n).toLocaleString('en-IN'),rl=()=>setTimeout(()=>location.reload(),800);
function packageView(mode){
  const table=mode==='table';
  document.getElementById('packageCards').hidden=table;
  document.getElementById('packageTable').hidden=!table;
  document.querySelectorAll('[data-package-view]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.packageView===mode)));
  try{localStorage.setItem('packageView',mode)}catch(e){}
}
document.querySelectorAll('[data-package-view]').forEach(b=>b.addEventListener('click',()=>packageView(b.dataset.packageView)));
try{if(localStorage.getItem('packageView')==='table')packageView('table')}catch(e){}
function pv(){const m=$('#p_pricing').val(),pr=+$('#p_price').val()||0,mn=+$('#p_min').val()||0,per=$('#p_period').val()=='yearly'?'year':'month',custom=m==='custom';
 $('#priceRow').toggle(!custom);$('.pmin').toggle(m=='per_student');$('#priceLbl').text(m=='flat'?'Price (₹)':'Price per student (₹)');
 $('#pv').text(custom?'Each school is billed at its agreed custom price':m=='flat'?'Every school pays '+fmt(pr)+' / '+per:'100 students → '+fmt(Math.max(mn,pr*100))+' · 500 students → '+fmt(Math.max(mn,pr*500))+' / '+per)}
$('#p_pricing,#p_price,#p_min,#p_period').on('input change',pv);
function openP(p){p=p||{};$('#pT').text(p.id?'Edit package':'New package');$('#p_id').val(p.id||'');$('#p_name').val(p.name||'');$('#p_desc').val(p.description||'');
 $('#p_pricing').val(p.pricing||'flat');$('#p_period').val(p.period||'monthly');$('#p_price').val(p.price||'');$('#p_min').val(p.min_price||'');$('#p_cap').val(p.student_limit||'');$('#p_active').prop('checked',p.id?!!p.active:true);pv();$('#pDlg')[0].showModal()}
$('#pNew').click(()=>openP());$('.pEdit').click(function(){openP($(this).data('p'))});
$('#pSave').click(()=>{const id=$('#p_id').val(),pricing=$('#p_pricing').val();post('/super/packages'+(id?'/'+id:''),{name:$('#p_name').val(),description:$('#p_desc').val(),pricing,period:$('#p_period').val(),price:pricing==='custom'?0:$('#p_price').val(),min_price:pricing==='per_student'?$('#p_min').val():'',student_limit:$('#p_cap').val(),active:$('#p_active').is(':checked')?1:0},rl)});
$('.pDel').click(async function(){if(await confirmAction('Delete this package?'))post('/super/packages/'+$(this).data('id')+'/delete',{},rl)});
</script>@endpush
@endsection
