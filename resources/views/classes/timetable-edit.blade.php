@extends('layouts.app')
@section('content')
<div class="row"><div style="margin-right:auto"><h2>Prepare weekly timetable</h2><p class="sub">{{ $classroom->name }} · {{ $week->format('d M Y') }} – {{ $week->copy()->addDays(6)->format('d M Y') }}</p></div>
<a class="btn alt" href="/classes/{{ $classroom->id }}?week={{ $week->toDateString() }}#timetable">Back to timetable</a></div>
<div class="card"><p class="mut">Publish by {{ $week->copy()->subSecond()->format('D, d M Y H:i') }}. This week locks at Monday 00:00.</p>
@if($assignments->isEmpty())
  <div class="form-alert">No active subject teachers are assigned to this class. Ask an administrator to add assignments in Class setup.</div>
@else
  @php
    $rows = old('slots');
    if (!is_array($rows)) {
      $rows = $schedule?->slots->map(fn($s) => ['day' => $s->day, 'assignment' => $s->assignment_id,
        'start' => substr($s->starts_at, 0, 5), 'end' => substr($s->ends_at, 0, 5)])->all() ?: [[]];
    }
  @endphp
  <form method="post" action="/classes/{{ $classroom->id }}/timetable" id="timetableForm">@csrf
    <input type="hidden" name="week" value="{{ $week->toDateString() }}">
    <div id="slotRows">@foreach($rows as $i => $slot)
      @include('classes._slot-input', ['index' => $i, 'slot' => $slot])
    @endforeach</div>
    <div class="row"><button type="button" class="alt" id="addSlot">+ Add period</button>
      @if($schedule?->status !== 'published')<button name="action" value="draft" class="alt">Save draft</button>@endif
      <button name="action" value="publish">Publish timetable</button>
    </div>
  </form>
  <template id="slotTemplate">@include('classes._slot-input', ['index' => '__INDEX__', 'slot' => []])</template>
@endif
</div>
@endsection
@push('js')<script>
const slotRows=document.getElementById('slotRows'), addSlot=document.getElementById('addSlot');
if(slotRows && addSlot){
  let index=Date.now();
  addSlot.addEventListener('click',()=>{
    if(slotRows.children.length>=100)return;
    slotRows.insertAdjacentHTML('beforeend',document.getElementById('slotTemplate').innerHTML.replaceAll('__INDEX__',String(index++)));
  });
  slotRows.addEventListener('click',e=>{const button=e.target.closest('.remove-slot');if(button)button.closest('.slot-input').remove()});
}
</script>@endpush
