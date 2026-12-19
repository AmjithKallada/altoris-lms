@push('styles')
<link rel="stylesheet" href="/css/dashboard-analytics.css?v=1">
<link rel="stylesheet" href="/css/platform-analytics.css?v=1">
@endpush
<section class="analytics-section platform-analytics" aria-labelledby="platform-analytics-title">
  <div class="analytics-heading">
    <div><span class="section-kicker">PLATFORM ANALYTICS</span><h2 id="platform-analytics-title">Growth &amp; activity</h2></div>
    <form method="get" action="/super" class="analytics-filter">
      <label for="platformMonths">Trend period</label>
      <select id="platformMonths" name="months" onchange="this.form.submit()">
        @foreach([3,6,12] as $m)<option value="{{ $m }}" @selected($analytics['months'] === $m)>Last {{ $m }} months</option>@endforeach
      </select><noscript><button>Apply</button></noscript>
    </form>
  </div>
  <div class="platform-chart-grid">
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>Subscription payments</h3><p>Company ledger receipts by payment date. Voided entries excluded.</p></div>
        <a href="/company/payments">Ledger →</a></div>
      @include('super._trend-chart', ['trend' => $analytics['trend'], 'series' => ['payments' => 'Received'], 'currency' => true])
    </article>
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>Institution registrations</h3><p>Schools, colleges and tuition centres added each month.</p></div>
        <a href="/super/schools">Directory →</a></div>
      @include('super._trend-chart', ['trend' => $analytics['trend'], 'series' => ['schools' => 'Institutions'], 'currency' => false])
    </article>
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>Student enrollment</h3><p>Active student records added each month across institutions.</p></div></div>
      @include('super._trend-chart', ['trend' => $analytics['trend'], 'series' => ['students' => 'Students'], 'currency' => false])
    </article>
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>Support feedback</h3><p>Complaints and praises logged each month.</p></div>
        <a href="/company/support">Support →</a></div>
      @include('super._trend-chart', ['trend' => $analytics['trend'], 'series' => ['complaints' => 'Complaints', 'praises' => 'Praises'], 'currency' => false])
    </article>
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>Institution mix</h3><p>All registered institutions by type.</p></div></div>
      @php($typeTotal = $analytics['types']->sum())
      @forelse($analytics['types'] as $type => $count)
        <div class="method-row"><div><span>{{ ucfirst($type) }}</span><b>{{ number_format($count) }}</b></div>
          <div class="method-track"><i style="width:{{ $typeTotal ? round($count * 100 / $typeTotal, 2) : 0 }}%"></i></div></div>
      @empty<p class="mut">No institutions registered yet.</p>@endforelse
    </article>
    <article class="card analytics-card">
      <div class="analytics-card-head"><div><h3>Payment methods</h3><p>Non-voided platform payments this month.</p></div></div>
      @php($methodTotal = $analytics['methods']->sum())
      @forelse($analytics['methods'] as $method => $amount)
        <div class="method-row"><div><span>{{ strtoupper($method) }}</span><b>₹{{ number_format($amount, 2) }}</b></div>
          <div class="method-track"><i style="width:{{ $methodTotal ? round($amount * 100 / $methodTotal, 2) : 0 }}%"></i></div></div>
      @empty<p class="mut">No platform payments recorded this month.</p>@endforelse
    </article>
  </div>
</section>
