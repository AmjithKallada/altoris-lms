@php($__ch = \App\Models\School::current()->channels)
@foreach(['whatsapp' => 'WhatsApp', 'sms' => 'SMS', 'email' => 'Email'] as $k => $l)@if(in_array($k, $__ch))<label><input type="checkbox" class="ch" value="{{ $k }}" checked> {{ $l }}</label> @endif @endforeach
@unless(count($__ch))<span class="err">No channel enabled — see Settings</span>@endunless
