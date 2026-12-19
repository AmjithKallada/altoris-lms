<div class="card">
  <div class="academic-line"><div><h3>Weekly timetable</h3><p class="mut">{{ $week->format('d M Y') }} – {{ $week->copy()->addDays(6)->format('d M Y') }}</p></div>
  @if($schedule)<span class="chip {{ $schedule->status === 'published' ? 'ok' : 'warn' }}">{{ ucfirst($schedule->status) }}</span>@endif</div>
  <p class="mut">Publish each week by {{ $week->copy()->subSecond()->format('D, d M Y g:i A') }}. Weeks run Monday–Sunday · {{ config('app.timezone') }}.</p>
  <div class="row">
    <a class="btn alt sm" href="?week={{ $week->copy()->subWeek()->toDateString() }}#timetable">← Previous week</a>
    <a class="btn alt sm" href="?week={{ now()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString() }}#timetable">This week</a>
    <a class="btn alt sm" href="?week={{ $week->copy()->addWeek()->toDateString() }}#timetable">Next week →</a>
    @if($canPlanSchedule)
      <a class="btn" href="/classes/{{ $classroom->id }}/timetable/edit?week={{ ($canEditSchedule ? $week : now()->startOfWeek(\Carbon\Carbon::MONDAY)->addWeek())->toDateString() }}">{{ $canEditSchedule ? 'Edit week' : 'Plan next week' }}</a>
    @endif
  </div>
  @if(!$schedule)<div class="form-alert">No published timetable available for this week.</div>@endif
  @php($slots = $schedule?->slots ?? collect())
  <div class="week-days">
  @foreach(range(1,7) as $day)
    @php($dayDate = $week->copy()->addDays($day - 1))
    @php($closure = $closures->get($dayDate->toDateString()))
    @php($closeTime = $closure?->close_time ? substr($closure->close_time, 0, 5) : null)
    @php($closeTimeLabel = $closeTime ? \Carbon\Carbon::createFromFormat('H:i', $closeTime)->format('g:i A') : null)
    <section class="week-day"><h4>{{ $dayDate->format('l, d M') }}</h4>
      @if(auth()->user()->role === 'admin')
        <button type="button" class="alt sm timetable-leave-trigger"
          data-timetable-closure-open="{{ $dayDate->toDateString() }}"
          data-timetable-closure-exists="{{ $closure ? 'true' : 'false' }}"
          data-timetable-closure-title="{{ $closure?->title ?? '' }}"
          data-timetable-closure-details="{{ $closure?->details ?? '' }}"
          data-timetable-closure-time="{{ $closeTime ?? '' }}">{{ $closure ? 'Edit leave' : 'Add leave' }}</button>
      @endif
      @if($closure)<div class="closed-day"><strong>{{ $closure->title }}</strong><small>{{ $closeTimeLabel ? 'School closes at '.$closeTimeLabel : 'School closed all day' }}</small>@if($closure->details)<small>{{ $closure->details }}</small>@endif</div>@endif
      @forelse($slots->where('day', $day)->sortBy('starts_at') as $slot)
        @php($cancelled = $closure && (!$closeTime || substr($slot->starts_at, 0, 5) >= $closeTime))
        @php($shortened = $closeTime && !$cancelled && substr($slot->ends_at, 0, 5) > $closeTime)
        @php($startTimeLabel = \Carbon\Carbon::createFromFormat('H:i', substr($slot->starts_at, 0, 5))->format('g:i A'))
        @php($endTimeLabel = \Carbon\Carbon::createFromFormat('H:i', $shortened ? $closeTime : substr($slot->ends_at, 0, 5))->format('g:i A'))
        <div class="period {{ $cancelled ? 'period-cancelled' : ($shortened ? 'period-shortened' : '') }}">
          <strong>{{ $slot->assignment->course->name }}</strong>
          <small>{{ $startTimeLabel }}–{{ $endTimeLabel }} · {{ $slot->assignment->teacher->name }}</small>
          @if($cancelled)<span class="chip warn">Cancelled</span>@elseif($shortened)<span class="chip warn">Ends early</span>@endif
        </div>
      @empty<p class="mut">No periods</p>@endforelse
    </section>
  @endforeach
  </div>
</div>
@if($timetableMessage && $canPlanSchedule)
<div class="card timetable-share">
  <h3>Share this week's timetable</h3>
  <p class="mut">Share the published schedule with guardians or open WhatsApp and choose the class group.</p>
  <label class="f">Message preview<textarea rows="5" readonly id="scheduleMessage">{{ $timetableMessage }}</textarea></label>
  <div class="row">
    <a class="btn" href="https://wa.me/?text={{ rawurlencode($timetableMessage) }}" target="_blank" rel="noopener noreferrer">Open WhatsApp share</a>
    <button type="button" class="alt" id="copySchedule">Copy message</button>
    <span class="mut" id="copyScheduleStatus" role="status"></span>
  </div>
  <form method="post" action="/classes/{{ $classroom->id }}/timetable/send" onsubmit="return confirmForm(event, 'Send this timetable to the class guardians using the selected channels?')">@csrf
    <input type="hidden" name="week" value="{{ $week->toDateString() }}">
    <div class="row"><b>Send directly to guardians</b>
      @foreach(\App\Models\School::current()->channels as $channel)
        <label><input type="checkbox" name="channels[]" value="{{ $channel }}" @checked($channel === 'whatsapp')> {{ ucfirst($channel) }}</label>
      @endforeach
      @if(count(\App\Models\School::current()->channels))<button type="submit">Send to guardians</button>
      @else<span class="mut">Enable a notification channel in Settings.</span>@endif
    </div>
  </form>
</div>
<script>
document.getElementById('copySchedule')?.addEventListener('click',async()=>{
  const field=document.getElementById('scheduleMessage'), status=document.getElementById('copyScheduleStatus');
  try { await navigator.clipboard.writeText(field.value); status.textContent='Copied.'; }
  catch (_) { field.focus(); field.select(); status.textContent='Message selected. Copy it with your device’s copy command.'; }
});
</script>
@endif
