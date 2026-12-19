@extends('layouts.public')
@push('styles')
<link rel="stylesheet" href="/css/faq.css?v=1">
@endpush
@push('scripts')
<script src="/js/faq.js?v=1" defer></script>
@endpush
@section('content')
<section class="help-hero">
  <div class="site-wrap help-hero-grid">
    <div class="help-hero-copy">
      <nav class="help-crumb" aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">/</span><span aria-current="page">Help centre</span></nav>
      <div class="help-kicker"><span></span> ALTIORA Help Centre</div>
      <h1>How can we help?</h1>
      <p>Find clear answers about setting up ALTIORA, managing your institution and making the most of your workspace.</p>
      <form class="help-search" action="/faq" method="get" role="search" data-faq-search>
        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="2"/><path d="m16 16 5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <label class="help-sr" for="help-query">Search frequently asked questions</label>
        <input id="help-query" type="search" name="q" value="{{ $query }}" maxlength="120" placeholder="Search FAQs" autocomplete="off">
        <input type="hidden" name="category" value="{{ $category }}" data-faq-category-input>
        <button type="submit">Search</button>
      </form>
    </div>
    <div class="help-art" aria-hidden="true"><img src="/art/help-centre.svg" alt="" width="560" height="330"></div>
  </div>
</section>
<section class="help-body site-wrap" data-faq-root data-category="{{ $category }}">
  <aside class="help-sidebar">
    <div class="help-side-title">Browse topics</div>
    <nav aria-label="FAQ topics" class="help-topics">
      <a href="/faq?{{ http_build_query(['q' => $query]) }}" data-faq-topic="all" @if($category === 'all') aria-current="true" @endif>
        <span>All questions</span><small>{{ count($faqs) }}</small>
      </a>
      @foreach($groups as $slug => $group)
      <a href="/faq?{{ http_build_query(['category' => $slug, 'q' => $query]) }}" data-faq-topic="{{ $slug }}" @if($category === $slug) aria-current="true" @endif>
        <span>{{ $group['label'] }}</span><small>{{ count($group['items']) }}</small>
      </a>
      @endforeach
    </nav>
    <div class="help-side-note"><b>Explore ALTIORA</b><a href="/#features">Explore features <span aria-hidden="true">→</span></a></div>
  </aside>
  <div class="help-content">
    <div class="help-heading">
      <div><div class="help-eyebrow">Knowledge base</div><h2>Frequently asked questions</h2></div>
      <p class="help-count" aria-live="polite" data-faq-count>{{ $visibleCount }} {{ $visibleCount === 1 ? 'question' : 'questions' }}</p>
    </div>
    @foreach($groups as $slug => $group)
    <section class="help-group" data-faq-group="{{ $slug }}" @if(!$group['visible']) hidden @endif>
      <h3>{{ $group['label'] }}</h3>
      <div class="help-questions">
        @foreach($group['items'] as $item)
        <details class="help-item" data-faq-item @if(!$item['visible']) hidden @endif>
          <summary><span>{{ $item['question'] }}</span><span class="help-expand" aria-hidden="true"></span></summary>
          <div class="help-answer">{{ $item['answer'] }}</div>
        </details>
        @endforeach
      </div>
    </section>
    @endforeach
    <div class="help-empty" data-faq-empty @if($visibleCount > 0) hidden @endif>
      <h3>No matching questions</h3><p>Try a shorter search or browse all topics.</p>
      <a class="site-button primary" href="/faq" data-faq-reset>Show all questions</a>
    </div>
  </div>
</section>
<section class="help-next-wrap site-wrap">
  <div class="help-next">
    <div><div class="help-eyebrow">Get started</div><h2>Ready to bring your institution together?</h2>
      <p>Explore the workspace with a free trial.</p></div>
    <a class="site-button light" href="/register">Start free trial <span aria-hidden="true">→</span></a>
  </div>
</section>
@endsection
