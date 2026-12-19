@if(auth()->user()->role === 'admin')
<dialog class="calendar-closure-dialog" data-calendar-closure-dialog>
  <h3 data-closure-heading>Mark school closure</h3>
  <p class="mut">This school-wide change applies to every class. Timetable periods already in progress are shortened; periods starting at or after the closing time are cancelled.</p>
  <label class="f">Date<input type="date" data-closure-date required></label>
  <fieldset class="calendar-closure-mode">
    <legend>School schedule</legend>
    <label><input type="radio" name="closure_mode" value="all_day" checked> Closed all day</label>
    <label><input type="radio" name="closure_mode" value="early_close"> Close early</label>
  </fieldset>
  <label class="f" data-closure-time-wrap hidden>Closing time<input type="time" data-closure-time></label>
  <label class="f">Title<input type="text" data-closure-title value="School closure" maxlength="120" required></label>
  <label class="f">Details (optional)<textarea data-closure-details rows="3" maxlength="1000"></textarea></label>
  <label class="calendar-closure-notify"><input type="checkbox" data-closure-notify> Notify guardians now</label>
  @php($closureChannels = \App\Models\School::current()->channels)
  @if(count($closureChannels))
    <div class="calendar-closure-channels" data-closure-channels>
      @foreach($closureChannels as $channel)<label><input type="checkbox" value="{{ $channel }}" checked> {{ ucfirst($channel) }}</label>@endforeach
    </div>
  @else
    <p class="mut">No notification channels are enabled. You can still save the closure.</p>
  @endif
  <div class="row"><button type="button" data-closure-save>Save closure</button><button type="button" class="alt" onclick="this.closest('dialog').close()">Cancel</button></div>
</dialog>
@endif
