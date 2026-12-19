<form method="post" action="/feedback" class="card feedback-form">@csrf
  @if(isset($classroom))
    <input type="hidden" name="classroom_id" value="{{ $classroom->id }}"><input type="hidden" name="from_class" value="1">
  @else
    <label class="f">Scope<select name="classroom_id"><option value="">Institution wide</option>
      @foreach($classes as $c)<option value="{{ $c->id }}" @selected((string) ($classId ?? '') === (string) $c->id)>{{ $c->name }}</option>@endforeach
    </select></label>
  @endif
  <label class="f">Feedback type<select name="type" required>
    @foreach($types as $key => $label)<option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>@endforeach
  </select></label>
  <label class="f">Subject<input name="subject" maxlength="160" value="{{ old('subject') }}" required placeholder="A short summary"></label>
  <label class="f">Details<textarea name="details" maxlength="5000" rows="4" required placeholder="Describe your feedback or request">{{ old('details') }}</textarea></label>
  <button type="submit">Submit to support</button>
</form>
