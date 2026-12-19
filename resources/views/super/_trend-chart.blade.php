@php
  $peak = 1;
  foreach ($series as $key => $label) $peak = max($peak, $trend->max($key));
  $hasValues = false;
  foreach ($series as $key => $label) if ($trend->max($key) > 0) $hasValues = true;
@endphp
<div class="chart-legend">
  @foreach($series as $key => $label)<span><i class="key platform-series-{{ $loop->index }}"></i>{{ $label }}</span>@endforeach
</div>
<div class="platform-plot">
<div class="platform-axis" aria-hidden="true">
  @foreach([$peak, $peak / 2, 0] as $tick)<span>{{ $currency ? '₹' : '' }}{{ number_format($tick, $tick < 10 && $tick != floor($tick) ? 1 : 0) }}</span>@endforeach
</div>
<div class="analytics-scroll"><div class="column-chart" style="--columns:{{ $trend->count() }}">
  @foreach($trend as $month)
    <div class="column-item"><div class="column-plot" role="img"
      aria-label="{{ $month['label'] }}: @foreach($series as $key => $label){{ $label }} {{ $currency ? '₹' : '' }}{{ number_format($month[$key], $currency ? 2 : 0) }}{{ !$loop->last ? ', ' : '' }}@endforeach">
      @foreach($series as $key => $label)
        <span class="column-bar platform-series-{{ $loop->index }}" style="height:{{ round($month[$key] * 100 / $peak, 2) }}%"
          title="{{ $label }} · {{ $currency ? '₹' : '' }}{{ number_format($month[$key], $currency ? 2 : 0) }}"></span>
      @endforeach
    </div><small>{{ $month['label'] }}</small></div>
  @endforeach
</div></div></div>
@unless($hasValues)<p class="mut platform-empty">No recorded activity in this period.</p>@endunless
<details class="chart-values"><summary>View monthly values</summary>
  <p class="mut">Change compares each month with the preceding month. The current month is partial.</p>
  <div class="tw"><table><thead><tr><th>Month</th>@foreach($series as $label)<th>{{ $label }}</th><th>Change</th>@endforeach</tr></thead><tbody>
    @foreach($trend as $month)
      @php($previous = $trend->get($loop->index - 1))
      <tr><td>{{ $month['label'] }}</td>@foreach($series as $key => $label)
        <td>{{ $currency ? '₹' : '' }}{{ number_format($month[$key], $currency ? 2 : 0) }}</td>
        <td>@if(!$previous)—@elseif($previous[$key] == 0){{ $month[$key] > 0 ? 'New' : '—' }}@else{{ number_format(($month[$key] - $previous[$key]) * 100 / $previous[$key], 1) }}% @endif</td>
      @endforeach</tr>
    @endforeach
  </tbody></table></div>
</details>
