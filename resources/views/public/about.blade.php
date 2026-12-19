@extends('layouts.public')
@section('content')
<section class="preview-section"><div class="site-wrap">
  <div class="section-kicker-site">About ALTIORA</div>
  <h1>{{ $content['about_title'] }}</h1>
  <p class="hero-lead">{{ $content['about_intro'] }}</p>
  <div class="preview-intro"><div><h2>{{ $content['about_heading'] }}</h2>
    <p style="white-space:pre-line">{{ $content['about_body'] }}</p>
    @if($content['mission'])<p style="white-space:pre-line">{{ $content['mission'] }}</p>@endif
  </div></div>
  @if(!empty($content['team']))
    <section><h2>Our team</h2>
      <div class="preview-intro">
        @foreach($content['team'] as $member)
          <article><h3>{{ $member['name'] }}</h3><b>{{ $member['role'] }}</b><p>{{ $member['bio'] ?? '' }}</p></article>
        @endforeach
      </div>
    </section>
  @endif
  <a class="site-button primary" href="/contact">Contact us</a>
</div></section>
@endsection
