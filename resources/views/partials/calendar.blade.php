<section class="calendar-widget" data-calendar-widget data-calendar-endpoint="{{ $endpoint }}">
  <div class="calendar-toolbar">
    <button type="button" class="calendar-nav" data-calendar-prev aria-label="Previous month">‹</button>
    <h2 data-calendar-title>Calendar</h2>
    <button type="button" class="calendar-nav" data-calendar-next aria-label="Next month">›</button>
  </div>
  <div class="calendar-body">
    <div class="calendar-month">
      <div class="calendar-weekdays" aria-hidden="true">
        @foreach(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)<span>{{ $weekday }}</span>@endforeach
      </div>
      <div class="calendar-grid" data-calendar-grid role="grid" aria-label="Calendar dates"></div>
    </div>
    <section class="calendar-agenda" aria-label="Events for selected date">
      <h3 data-calendar-date></h3>
      @if(auth()->user()->role === 'admin')
        <div class="calendar-agenda-actions">
          <button type="button" class="alt sm" data-calendar-closure-open>Mark school closure</button>
          <button type="button" class="danger sm" data-calendar-closure-remove hidden>Remove closure</button>
        </div>
      @endif
      <p class="calendar-day-empty" data-calendar-empty hidden>Nothing scheduled for this day.</p>
      <ul data-calendar-events></ul>
    </section>
  </div>
  <p class="calendar-status" data-calendar-status role="status" aria-live="polite">Loading calendar…</p>
  <button type="button" class="alt sm" data-calendar-retry hidden>Try again</button>
</section>
@if(auth()->user()->role === 'admin' && !($closureDialogOutside ?? false))
  @include('partials.calendar-closure-dialog')
@endif
