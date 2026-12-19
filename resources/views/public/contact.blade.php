@extends('layouts.public')
@push('styles')
<link rel="stylesheet" href="/css/contact.css?v=1">
@endpush
@section('content')
<section class="preview-section"><div class="site-wrap contact-wrap">
  <div class="section-kicker-site">Contact ALTIORA</div>
  <h1>{{ $content['contact_title'] }}</h1>
  <p>{{ $content['contact_intro'] }}</p>
  @if($content['contact_email'] || $content['contact_phone'] || $content['contact_address'] || $content['contact_hours'])
    <div class="contact-details">
      @if($content['contact_email'])<p>Email · <a href="mailto:{{ $content['contact_email'] }}">{{ $content['contact_email'] }}</a></p>@endif
      @if($content['contact_phone'])<p>Phone · {{ $content['contact_phone'] }}</p>@endif
      @if($content['contact_address'])<p style="white-space:pre-line">Address · {{ $content['contact_address'] }}</p>@endif
      @if($content['contact_hours'])<p>Hours · {{ $content['contact_hours'] }}</p>@endif
    </div>
  @endif
  @if(session('ok'))<p class="contact-success" role="status">{{ session('ok') }}</p>@endif
  <div class="validation-summary" data-validation-summary role="alert" hidden><strong>Please fix the following errors</strong><ul></ul></div>
  <form class="contact-form" method="post" action="/contact">
    @csrf
    <label>Your name<input name="name" value="{{ old('name') }}" maxlength="120" required autocomplete="name"></label>
    <label>Email address<input type="email" name="email" value="{{ old('email') }}" maxlength="255" required autocomplete="email"></label>
    <label>Phone (optional)<input type="tel" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel"></label>
    <label>Institution (optional)<input name="institution" value="{{ old('institution') }}" maxlength="120" autocomplete="organization"></label>
    <label class="contact-full">How can we help?<textarea name="message" rows="5" maxlength="5000" required>{{ old('message') }}</textarea></label>
    <button class="site-button primary contact-full">Send enquiry</button>
  </form>
</div></section>
@endsection
