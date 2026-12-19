@extends('layouts.public')
@section('content')
<section class="site-section public-content"><div class="site-wrap">
  <div class="breadcrumb"><a href="/">Home</a> / <a href="/#features">Features</a> / {{ $feature['title'] }}</div>
  <div class="section-heading"><div class="section-kicker-site">Platform capabilities</div><h1>{{ $feature['title'] }}</h1>
    <p>{{ $feature['intro'] }}</p></div>
  <div class="detail-points"><h2>What you can do</h2>
    <ul>@foreach($feature['points'] as $point)<li>{{ $point }}</li>@endforeach</ul></div>
  <div class="content-cta"><a class="site-button primary" href="/register">Start free trial →</a>
    <a class="text-link" href="/#product-preview">Explore the workspace →</a></div>
  <div class="related-features"><h2>Explore more features</h2><div>
    @foreach($features as $key => $item)
      @if($key !== $slug)<a href="/features/{{ $key }}">{{ $item['title'] }} →</a>@endif
    @endforeach
  </div></div>
</div></section>
@endsection
