<div class="faq-list">
  @foreach($faqs as [$question, $answer])
    <details class="faq-item" id="question-{{ $loop->iteration }}">
      <summary><span>{{ $question }}</span><i aria-hidden="true"></i></summary>
      <p>{{ $answer }}</p>
    </details>
  @endforeach
</div>
