@php($__e = ['🦊','🐼','🐨','🦁','🐯','🐸','🐵','🦄','🐙','🐧','🦉','🐢','🐬','🦋','🐝','🐰'])
<span class="av {{ !empty($big) ? 'big' : '' }}" style="--h:{{ crc32($n) % 360 }}">@if(!empty($ini)){{ mb_strtoupper(collect(preg_split('/\s+/', trim($n)))->take(2)->map(fn($w) => mb_substr($w, 0, 1))->join('')) }}@else{{ $__e[crc32($n) % 16] }}@endif</span>
