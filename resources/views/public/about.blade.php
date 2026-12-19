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
    <section class="team-section">
      <h2>Our team</h2>
      <div class="team-grid">
        @foreach($content['team'] as $member)
          <article class="team-card">
            @if(!empty($member['image']))
              <img class="team-photo" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($member['image']) }}" alt="{{ $member['name'] }}">
            @else
              <div class="team-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($member['name'], 0, 1)) }}</div>
            @endif
            <h3>{{ $member['name'] }}</h3><b>{{ $member['role'] }}</b><p>{{ $member['bio'] ?? '' }}</p>
          </article>
        @endforeach
      </div>
    </section>
  @endif
  <a class="site-button primary" href="/contact">Contact us</a>
</div></section>
@endsection
