@push('styles')<link rel="stylesheet" href="/css/dashboard-analytics.css?v=1">@endpush
@php
  $trend = $analytics['trend'];
  $moneyMax = max(1, $trend->max('billed'), $trend->max('received'));
  $enrolMax = max(1, $trend->max('enrolled'));
  $methodTotal = $analytics['methods']->sum();
  $statuses = ['present' => 'Present', 'late' => 'Late', 'absent' => 'Absent', 'leave' => 'Leave'];
@endphp
<section class="analytics-section" aria-labelledby="analytics-title">
  <div class="analytics-heading">
    <div><span class="section-kicker">SCHOOL ANALYTICS</span><h2 id="analytics-title">Activity &amp; performance</h2></div>
    <form method="get" action="/dashboard" class="analytics-filter">
      <label for="analyticsMonths">Trend period</label>
      <select id="analyticsMonths" name="months" onchange="this.form.submit()">
        @foreach([3,6,12] as $m)<option value="{{ $m }}" @selected($analytics['months'] === $m)>Last {{ $m }} months</option>@endforeach
      </select><noscript><button>Apply</button></noscript>
    </form>
  </div>
  <div class="analytics-grid">
    <article class="card analytics-card analytics-wide">
      <div class="analytics-card-head"><div><h3>Fees &amp; collections</h3><p>Active students’ fees by due month; payments by received date.</p></div><a href="/fees">Open fees →</a></div>
      <div class="chart-legend"><span><i class="key billed"></i>Fees due</span><span><i class="key received"></i>Payments received</span></div>
      <div class="analytics-scroll"><div class="column-chart" style="--columns:{{ $trend->count() }}">
        @foreach($trend as $m)
          <div class="column-item">
            <div class="column-plot" role="img" aria-label="{{ $m['label'] }}: fees due ₹{{ number_format($m['billed'], 2) }}, received ₹{{ number_format($m['received'], 2) }}">
              <span class="column-bar billed" style="height:{{ round($m['billed'] * 100 / $moneyMax, 2) }}%" title="Fees due ₹{{ number_format($m['billed'], 2) }}"></span>
              <span class="column-bar received" style="height:{{ round($m['received'] * 100 / $moneyMax, 2) }}%" title="Received ₹{{ number_format($m['received'], 2) }}"></span>
            </div><small>{{ $m['label'] }}</small>
          </div>
        @endforeach
      </div></div>
      <details class="chart-values"><summary>View monthly values</summary><div class="tw"><table><thead><tr><th>Month</th><th>Fees due</th><th>Received</th></tr></thead><tbody>
        @foreach($trend as $m)<tr><td>{{ $m['label'] }}</td><td>₹{{ number_format($m['billed'], 2) }}</td><td>₹{{ number_format($m['received'], 2) }}</td></tr>@endforeach
      </tbody></table></div></details>
    </article>
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>Payment methods</h3><p>Received this month through today.</p></div></div>
      @forelse($analytics['methods'] as $method => $amount)
        <div class="method-row"><div><span>{{ strtoupper($method) }}</span><b>₹{{ number_format($amount) }}</b></div>
          <div class="method-track"><i style="width:{{ $methodTotal > 0 ? round($amount * 100 / $methodTotal, 2) : 0 }}%"></i></div></div>
      @empty<p class="mut">No payments recorded this month.</p>@endforelse
    </article>
    <article class="card analytics-card analytics-full">
      <div class="analytics-card-head"><div><h3>Attendance · last 14 days</h3><p>Recorded student days by status.</p></div></div>
      <div class="chart-legend">@foreach($statuses as $key => $label)<span><i class="key {{ $key }}"></i>{{ $label }}</span>@endforeach</div>
      @php($attMax = max(1, $analytics['attendance']->max('total')))
      <div class="analytics-scroll"><div class="column-chart attendance-columns" style="--columns:14">
        @foreach($analytics['attendance'] as $day)
          <div class="column-item"><div class="column-plot stacked" role="img" aria-label="{{ $day['label'] }}: @foreach($statuses as $key => $label){{ $label }} {{ $day['counts'][$key] ?? 0 }}{{ !$loop->last ? ', ' : '' }}@endforeach">
            @foreach($statuses as $key => $label)
              <span class="stack-segment {{ $key }}" style="height:{{ round(($day['counts'][$key] ?? 0) * 100 / $attMax, 2) }}%" title="{{ $label }} {{ $day['counts'][$key] ?? 0 }}"></span>
            @endforeach
          </div><small>{{ $day['label'] }}</small></div>
        @endforeach
      </div></div>
      <details class="chart-values"><summary>View daily values</summary><div class="tw"><table><thead><tr><th>Date</th>@foreach($statuses as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
        @foreach($analytics['attendance'] as $day)<tr><td>{{ $day['label'] }}</td>@foreach($statuses as $key => $label)<td>{{ $day['counts'][$key] ?? 0 }}</td>@endforeach</tr>@endforeach
      </tbody></table></div></details>
    </article>
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>New students</h3><p>Active students added each month.</p></div></div>
      <div class="analytics-scroll"><div class="column-chart compact-chart" style="--columns:{{ $trend->count() }}">
        @foreach($trend as $m)<div class="column-item"><div class="column-plot" role="img" aria-label="{{ $m['label'] }}: {{ $m['enrolled'] }} students">
          <span class="column-bar received" style="height:{{ round($m['enrolled'] * 100 / $enrolMax, 2) }}%" title="{{ $m['enrolled'] }} students"></span>
        </div><small>{{ $m['label'] }}</small></div>@endforeach
      </div></div>
    </article>
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>Academic performance</h3><p>Average scored marks by assessment month.</p></div></div>
      <div class="analytics-scroll"><div class="column-chart compact-chart" style="--columns:{{ $trend->count() }}">
        @foreach($trend as $m)<div class="column-item"><div class="column-plot" role="img" aria-label="{{ $m['label'] }}: {{ $m['average'] === null ? 'No scores' : $m['average'].' percent' }}">
          @if($m['average'] !== null)<span class="column-bar billed" style="height:{{ min(100, max(0, $m['average'])) }}%" title="{{ $m['average'] }}%"></span>@endif
        </div><small>{{ $m['label'] }}</small></div>@endforeach
      </div></div>
      <details class="chart-values"><summary>View score values</summary><ul>@foreach($trend as $m)<li>{{ $m['label'] }} · {{ $m['average'] === null ? 'No scores' : $m['average'].'%' }}</li>@endforeach</ul></details>
    </article>
  </div>
  <div class="analytics-activity">
    <div><small>Assessments this month</small><strong>{{ number_format($analytics['assessments']) }}</strong></div>
    <div><small>Homework posted this month</small><strong>{{ number_format($analytics['homework']) }}</strong></div>
    <div><small>Next week’s timetables published</small><strong>{{ $analytics['publishedNext'] }} / {{ $classes }}</strong></div>
  </div>
  <article class="card analytics-card">
    <div class="analytics-card-head"><div><h3>Class comparison</h3><p>Largest 10 classes. Attendance and scores cover the last 30 days. Fee balances are all-time.</p></div><a href="/classes">All classes →</a></div>
    <div class="tw"><table class="comparison-table"><thead><tr><th>Class</th><th>Students</th><th>Attendance</th><th>Average score</th><th>Outstanding</th></tr></thead><tbody>
      @forelse($analytics['classRows'] as $row)<tr><td><a href="/classes/{{ $row['id'] }}">{{ $row['name'] }}</a></td><td>{{ number_format($row['students']) }}</td>
        <td>{{ $row['attendance'] === null ? '—' : $row['attendance'].'%' }}</td><td>{{ $row['average'] === null ? '—' : $row['average'].'%' }}</td><td>₹{{ number_format($row['balance']) }}</td></tr>
      @empty<tr><td colspan="5">No classes yet.</td></tr>@endforelse
    </tbody></table></div>
  </article>
</section>
