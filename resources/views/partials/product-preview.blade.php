<div class="preview-wrap" id="product-preview">
  <div class="preview-window">
    <div class="preview-chrome">
      <div class="window-dots" aria-hidden="true"><i></i><i></i><i></i></div>
      <span class="chrome-address">workspace / institution</span><span class="sample-badge">Sample data</span>
    </div>
    <div class="preview-body">
      <div class="preview-sidebar">
        <div class="preview-brand">@include('partials.brand')</div>
        <div class="sidebar-label">Workspace</div>
        <div class="preview-tabs" role="tablist" aria-label="Workspace preview" aria-orientation="vertical">
          @foreach(['overview' => ['Overview','brand'], 'attendance' => ['Attendance','attendance'], 'fees' => ['Fees','fees'], 'schedule' => ['Timetable','notes']] as $key => [$label,$icon])
            <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" aria-selected="{{ $key === 'overview' ? 'true' : 'false' }}" tabindex="{{ $key === 'overview' ? '0' : '-1' }}" data-preview-tab="{{ $key }}">
              @include('partials.feature-icon', ['name' => $icon]) {{ $label }}
            </button>
          @endforeach
        </div>
        <div class="sidebar-profile"><span>IA</span><div><b>Institution admin</b><small>Preview account</small></div></div>
      </div>
      <div class="preview-content">
        <div class="preview-panel" role="tabpanel" id="panel-overview" aria-labelledby="tab-overview" tabindex="0">
          <div class="preview-heading"><div><span class="preview-eyebrow">Institution overview</span><h2>Campus dashboard</h2></div><span class="preview-date">This week</span></div>
          <div class="preview-stats">
            <div><small>Students</small><strong>1,240</strong><span>Enrolled</span></div>
            <div><small>Attendance</small><strong>94%</strong><span>Present today</span></div>
            <div><small>Classes</small><strong>32</strong><span>Active classes</span></div>
          </div>
          <div class="preview-chart">
            <div class="chart-title"><b>Attendance trend</b><small>Weekly overview</small></div>
            <svg class="trend-graphic" viewBox="0 0 560 130" preserveAspectRatio="none" role="img" aria-label="Illustrative weekly attendance trend">
              <defs><linearGradient id="trend-fill" x1="0" x2="0" y1="0" y2="1"><stop stop-color="#8175ff" stop-opacity=".4"/><stop offset="1" stop-color="#8175ff" stop-opacity="0"/></linearGradient></defs>
              <path d="M0 25H560M0 60H560M0 95H560M0 129H560" stroke="#8490bf" stroke-opacity=".22" stroke-dasharray="4 5"/>
              <path d="M0 91C38 91 59 54 95 61S150 90 190 65 244 35 280 44 341 75 375 48 430 17 468 25 525 17 560 10V130H0Z" fill="url(#trend-fill)"/>
              <path d="M0 91C38 91 59 54 95 61S150 90 190 65 244 35 280 44 341 75 375 48 430 17 468 25 525 17 560 10" stroke="#8e83ff" stroke-width="3" vector-effect="non-scaling-stroke" fill="none"/>
            </svg>
            <div class="chart-days" aria-hidden="true">@foreach(['Mon','Tue','Wed','Thu','Fri'] as $day)<span>{{ $day }}</span>@endforeach</div>
          </div>
          <div class="preview-activity"><span class="activity-dot"></span><div><b>Class updates ready</b><small>Attendance and notes are available to review</small></div></div>
        </div>
        @foreach([
          'attendance' => ['Daily register', 'Grade 8 · Monday', [['Aarav Shah','Present'],['Maya Rao','Present'],['Ishaan Mehta','Absent']]],
          'fees' => ['Fee overview', 'Current term', [['Grade 8 · Tuition','₹4,500 paid'],['Grade 9 · Tuition','₹3,000 due'],['Grade 10 · Tuition','₹4,500 paid']]],
          'schedule' => ['Weekly timetable', 'Grade 8 · Monday', [['09:00 · Mathematics','Ms Rao'],['10:00 · Science','Mr Shah'],['11:00 · English','Ms Sen']]],
        ] as $key => [$title, $subtitle, $rows])
          <div class="preview-panel" role="tabpanel" id="panel-{{ $key }}" aria-labelledby="tab-{{ $key }}" tabindex="0" hidden>
            <div class="preview-heading"><div><span class="preview-eyebrow">Workspace preview</span><h2>{{ $title }}</h2></div></div>
            <div class="preview-list"><b>{{ $subtitle }}</b>
              @foreach($rows as [$name,$value])
                <div><span>{{ $name }}</span><strong class="{{ $value === 'Absent' || str_contains($value, 'due') ? 'attention' : '' }}">{{ $value }}</strong></div>
              @endforeach
            </div>
            <p class="preview-hint">Illustrative {{ $key === 'schedule' ? 'timetable' : $key }} records</p>
          </div>
        @endforeach
      </div>
    </div>
  </div>
  <p class="preview-caption"><span></span> Select a workspace tab to explore</p>
</div>
