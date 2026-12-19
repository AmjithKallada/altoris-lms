<div class="slot-input">
  <label class="f">Day<select name="slots[{{ $index }}][day]" required>
    @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
      <option value="{{ $loop->iteration }}" @selected(($slot['day'] ?? 1) == $loop->iteration)>{{ $day }}</option>
    @endforeach
  </select></label>
  <label class="f">Subject and teacher<select name="slots[{{ $index }}][assignment]" required>
    <option value="">Choose assignment</option>
    @foreach($assignments as $a)<option value="{{ $a->id }}" @selected(($slot['assignment'] ?? '') == $a->id)>{{ $a->course->name }} · {{ $a->teacher->name }}</option>@endforeach
  </select></label>
  <label class="f">Start<input type="time" name="slots[{{ $index }}][start]" value="{{ $slot['start'] ?? '09:00' }}" required></label>
  <label class="f">End<input type="time" name="slots[{{ $index }}][end]" value="{{ $slot['end'] ?? '10:00' }}" required></label>
  <div class="slot-action"><span class="slot-action-label">Action</span><button type="button" class="danger sm remove-slot">Remove</button></div>
</div>
