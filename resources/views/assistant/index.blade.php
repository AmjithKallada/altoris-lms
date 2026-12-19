@extends('layouts.app')
@push('styles')<link rel="stylesheet" href="/css/automation-studio.css?v=1">@endpush
@section('content')
<div class="automation-studio">
  @if($classroom)<a class="btn alt sm" href="/classes/{{ $classroom->id }}#stream">← Back to {{ $classroom->name }}</a>@endif
  <header class="studio-hero">
    <div><span class="studio-kicker">Workspace tools</span><h2>Automation Studio</h2>
      <p>Review suggested tasks and prepare communications for your team.</p>
      @if($classroom)<span class="studio-scope">Class · {{ $classroom->name }}</span>@else<span class="studio-scope">Institution workspace</span>@endif
    </div>
    <div class="studio-mark" aria-hidden="true"><svg viewBox="0 0 48 48" fill="none"><path d="m25 5 4 13 13 5-13 5-4 15-5-15-14-5 14-5 5-13Z" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round"/></svg></div>
  </header>
  <div class="studio-grid">
    <section class="card studio-panel">
      <div class="studio-heading"><div><span class="studio-kicker">Automatic checks</span><h3>Suggested actions</h3></div><span class="chip">{{ $suggestionCount }} found</span></div>
      <p class="mut">Based on attendance, homework and published timetables in this workspace.</p>
      @forelse($suggestions as $suggestion)
      <article class="studio-suggestion"><div><b>{{ $suggestion['title'] }}</b><p>{{ $suggestion['detail'] }}</p></div>
        <a class="btn alt sm" href="{{ $suggestion['url'] }}">{{ $suggestion['label'] }} →</a></article>
      @empty<p class="studio-empty">No suggested actions right now.</p>@endforelse
      @if($suggestionCount > count($suggestions))<p class="mut">Showing the first {{ count($suggestions) }} actions. Open a class to review its own suggestions.</p>@endif
    </section>
    <section class="card studio-panel">
      <span class="studio-kicker">Communication tools</span><h3>Draft a family message</h3>
      <p class="mut">Choose a message type and add the details. Review the draft before sharing it through your usual class tools.</p>
      @if(count($classDrafts))
      <div class="studio-prepared" data-prepared-drafts>
        <b>Prepare from class data</b><p class="mut">Build a local draft from published schedules or upcoming class homework.</p>
        @foreach($classDrafts as $type => $text)
          <details><summary>{{ $draftTypes[$type] }}</summary>
            <textarea rows="5" readonly aria-label="{{ $draftTypes[$type] }} draft">{{ $text }}</textarea>
            <button type="button" class="alt sm" data-use-draft hidden>Use in editor</button>
          </details>
        @endforeach
      </div>
      @endif
      <form data-draft-form method="post" action="{{ $classroom ? '/classes/'.$classroom->id.'/assistant/draft' : '/assistant/draft' }}">@csrf
        <label class="f">Message type<select name="type">
          @foreach($draftTypes as $key => $label)<option value="{{ $key }}" @selected(old('type') === $key)>{{ $label }}</option>@endforeach
        </select></label>
        <label class="f">Staff notes<textarea name="context" rows="4" maxlength="1000" placeholder="Add general details, such as the topic or due date.">{{ old('context') }}</textarea></label>
        <label class="f">Draft method<select name="mode" data-draft-mode>
          <option value="template">Local template</option>
          <option value="ai" @disabled(!$aiConfigured)>AI-assisted draft{{ !$aiConfigured ? ' · setup required' : '' }}</option>
        </select></label>
        @if($aiConfigured)
        <label class="studio-consent" data-ai-consent><input type="checkbox" name="consent" value="1">
          I agree to send these notes to OpenAI for drafting. I have removed student names and sensitive information.</label>
        @else<p class="mut">AI drafting can be enabled by the system administrator. Local templates are available now.</p>@endif
        <button type="submit">Create draft</button>
        <p data-draft-status role="status" aria-live="polite">{{ $errors->first() }}</p>
        <label class="f">Editable draft<textarea name="result" rows="6" data-draft-result>{{ session('draft') }}</textarea></label>
        <button type="button" class="alt" data-copy-draft>Copy draft</button>
      </form>
    </section>
  </div>
  <section class="card studio-chat"><div class="studio-chat-icon" aria-hidden="true">✦</div>
    <div><span class="studio-kicker">In development</span><h3>AI Chatbot <span class="chip">Coming soon</span></h3>
      <p class="mut">A conversational assistant for navigating your workspace is planned for a future release.</p></div>
    <button class="alt" disabled>Coming soon</button>
  </section>
</div>
@endsection
@push('js')<script src="/js/automation-studio.js?v=1" defer></script>@endpush
