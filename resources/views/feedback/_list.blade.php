@forelse($tickets as $ticket)
<article class="card feedback-ticket">
  <div class="row"><span class="chip">{{ $types[$ticket->type] ?? ucfirst($ticket->type) }}</span>
    <span class="chip">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
    <small class="mut">#{{ $ticket->id }} · {{ $ticket->created_at->format('d M Y') }}</small></div>
  <h3>{{ $ticket->subject }}</h3>
  @if($ticket->relationLoaded('classroom'))<small class="mut">{{ $ticket->classroom?->name ?? 'Institution wide' }}</small>@endif
  <p style="white-space:pre-wrap">{{ $ticket->details }}</p>
  @foreach($ticket->replies as $reply)
    <div class="feedback-reply"><b>Support response</b><small class="mut"> · {{ $reply->created_at->format('d M Y') }}</small>
      <p style="white-space:pre-wrap">{{ $reply->body }}</p></div>
  @endforeach
</article>
@empty
<div class="card mut">No feedback has been submitted yet.</div>
@endforelse
@if($tickets->hasPages())
<div class="row"><span class="mut">Page {{ $tickets->currentPage() }} of {{ $tickets->lastPage() }}</span>
  @if($tickets->previousPageUrl())<a class="btn alt sm" href="{{ $tickets->previousPageUrl() }}{{ isset($classroom) ? '#feedback' : '' }}">Previous</a>@endif
  @if($tickets->nextPageUrl())<a class="btn alt sm" href="{{ $tickets->nextPageUrl() }}{{ isset($classroom) ? '#feedback' : '' }}">Next</a>@endif</div>
@endif
