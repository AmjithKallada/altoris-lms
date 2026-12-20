<!doctype html>
<html lang="en" data-default-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  @include('partials.public-seo', [
    'seoTitle' => 'ALTIORA | School & Institution Management Software',
    'seoDescription' => 'Manage school attendance, grades, timetables, student fees and family updates with ALTIORA. Explore tools for schools, colleges and tuition centres.',
    'seoPath' => '/', 'schema' => [\App\Support\PublicSeo::website(), \App\Support\PublicSeo::software()]
  ])
  @include('partials.favicon')
  <link rel="stylesheet" href="/css/product-site.css?v=5">
  @include('partials.theme-head')
  <script src="/js/product-site.js?v=2" defer></script>
</head>
<body class="product-site">
@include('partials.public-nav')
<main id="main">
  <header class="product-hero">
    <div class="site-wrap hero-grid">
      <div class="hero-copy">
        <div class="hero-kicker"><span></span> Education management platform</div>
        <h1>Your campus,<br><em>connected.</em></h1>
        <p class="hero-lead">One intelligent workspace for attendance, academics, finance and family communication.</p>
        <div class="hero-actions">
          <a class="site-button primary" href="/register">Start your 14-day trial <span aria-hidden="true">→</span></a>
          <a class="site-button outline" href="#product-preview"><span class="play-icon" aria-hidden="true">▶</span> Explore the workspace</a>
        </div>
        <p class="hero-note"><span aria-hidden="true">✓</span> No credit card needed <i></i> 14-day free trial</p>
      </div>
      <div class="hero-visual" aria-hidden="true">
        <img src="/art/altiora-orbit.svg" width="640" height="480" alt="">
        <div class="orbit-label orbit-attendance"><span class="orbit-icon">✓</span><div><small>Attendance</small><b>94% present</b></div></div>
        <div class="orbit-label orbit-schedule"><span class="orbit-icon">▦</span><div><small>Timetable</small><b>Week planned</b></div></div>
      </div>
    </div>
    <div class="site-wrap hero-audiences"><span>Designed for</span><b>Schools</b><i></i><b>Colleges</b><i></i><b>Tuition centres</b></div>
  </header>

  <section class="preview-section">
    <div class="site-wrap">
      <div class="preview-intro"><div><div class="section-kicker-site">Interactive product tour</div><h2>See the workspace in action.</h2></div>
        <p>Switch between views to explore sample records.</p></div>
      @include('partials.product-preview')
    </div>
  </section>

  <section id="features" class="site-section features-section">
    <div class="site-wrap">
      <div class="section-heading">
        <div class="section-kicker-site">Platform capabilities</div>
        <h2>Everything your campus needs.</h2>
        <p>From the morning register to the final fee receipt, keep your institution’s work connected.</p>
      </div>
      @php
        $features = [
          ['attendance', 'Attendance', 'Spot absences quickly with daily registers and share updates with families.', 'attendance'],
          ['grades', 'Grades & assessments', 'Keep term assessments and student scores together for a clearer view of progress.', 'grades'],
          ['fees', 'Fees & receipts', 'See outstanding dues, record payments and share receipts with families.', 'fees'],
          ['schedule', 'Timetables', 'Plan weekly schedules and check for teacher clashes across classes.', 'schedule'],
          ['portal', 'Family portal', 'Give families one link to check attendance, marks, homework and fees.', 'portal'],
          ['notes', 'Homework & notes', 'Share class or individual notes so learners can find their next steps.', 'notes'],
          ['news', 'Announcements', 'Publish institution updates and see which staff have read them.', 'news'],
          ['college', 'Courses & teachers', 'Manage courses and assign teachers to multiple subjects and classes.', 'college'],
        ];
        $featureSlugs = ['attendance' => 'attendance', 'grades' => 'assessments', 'fees' => 'fees', 'schedule' => 'timetables',
          'portal' => 'family-portal', 'notes' => 'homework', 'news' => 'announcements', 'college' => 'courses-and-teachers'];
      @endphp
      <div class="feature-grid">
        @foreach($features as [$icon, $title, $description, $preview])
          <article class="feature-card">
            <div class="feature-icon">@include('partials.feature-icon', ['name' => $icon === 'schedule' ? 'attendance' : $icon])</div>
            <h3>{{ $title }}</h3><p>{{ $description }}</p>
            @if($preview === 'attendance')
              <div class="feature-art art-attendance" aria-hidden="true"><span>Weekly attendance</span><div>@foreach([46,67,59,83,73,95,86] as $height)<i style="--h:{{ $height }}%"></i>@endforeach</div></div>
            @elseif($preview === 'fees')
              <div class="feature-art art-fees" aria-hidden="true"><span>Payment status</span><strong>₹4,500 <small>Paid</small></strong><i></i></div>
            @elseif($preview === 'schedule')
              <div class="feature-art art-schedule" aria-hidden="true"><span>Monday · Schedule</span><div><i></i><i></i><i></i></div></div>
            @endif
            @if(in_array($preview, ['attendance','fees','schedule']))
              <a class="feature-link" href="#product-preview" data-preview-link="{{ $preview }}">See preview <span aria-hidden="true">↗</span></a>
            @endif
            <a class="feature-link" href="/features/{{ $featureSlugs[$preview] }}">Explore feature <span aria-hidden="true">→</span></a>
          </article>
        @endforeach
      </div>
    </div>
  </section>

  <section class="site-section workflow-section">
    <div class="site-wrap">
      <div class="section-heading">
        <div class="section-kicker-site">Getting started</div>
        <h2>From setup to daily routines.</h2>
        <p>Build your workspace in a few straightforward steps.</p>
      </div>
      <div class="workflow-grid">
        @foreach([
          ['Create your institution', 'Choose your institution type and set up your administrator account.'],
          ['Add your people', 'Create classes, add students and assign teachers to subjects.'],
          ['Run your day', 'Record attendance, plan timetables, track fees and share updates.']
        ] as [$title, $description])
          <article class="workflow-step"><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
            <h3>{{ $title }}</h3><p>{{ $description }}</p>
          </article>
        @endforeach
      </div>
    </div>
  </section>

  <section id="for" class="site-section audience-section">
    <div class="site-wrap">
      <div class="section-heading">
        <div class="section-kicker-site">Who it's for</div>
        <h2>Built for your institution.</h2>
        <p>Choose your institution type during setup to tailor terminology and grading.</p>
      </div>
      <div class="audience-grid">
        @foreach([
          ['school','Schools','Keep teachers and families in sync with daily attendance, homework and term results.'],
          ['college','Colleges','Organize courses, faculty, assessments and student fee records.'],
          ['tuition','Tuition centres','Manage batches, attendance and recurring fees in one workspace.']
        ] as [$icon, $title, $description])
          <article class="audience-card">
            <div class="audience-icon">@include('partials.feature-icon', ['name' => $icon])</div>
            <h3>{{ $title }}</h3><p>{{ $description }}</p>
            <a href="/register?type={{ $icon }}">Get started <span aria-hidden="true">→</span></a>
          </article>
        @endforeach
      </div>
    </div>
  </section>

  <section id="pricing" class="site-section pricing-section">
    <div class="site-wrap">
      <div class="section-heading">
        <div class="section-kicker-site">Pricing</div>
        <h2>Plans for your scale.</h2>
        <p>Compare available plans and start with a free trial.</p>
      </div>
      <div class="pricing-grid">
        @forelse($packages as $p)
          <article class="plan-card">
            <div class="plan-type">{{ $p->kindLabel() }}</div>
            <h3>{{ $p->name }}</h3>
            @if($p->isCustom())
              <div class="plan-price">Let’s talk</div>
              <p class="plan-period">Agreed for your institution</p>
            @else
              <div class="plan-price">@if((float) $p->price === 0.0)Free @else ₹{{ rtrim(rtrim(number_format($p->price, 2, '.', ''), '0'), '.') }} @endif</div>
              <p class="plan-period">/ {{ $p->pricing === 'per_student' ? 'student / ' : '' }}{{ $p->period === 'yearly' ? 'year' : 'month' }}</p>
            @endif
            <p>{{ $p->description }}</p>
            <ul><li>{{ $p->student_limit ? 'Up to '.number_format($p->student_limit).' students' : 'Unlimited students' }}</li>
              @if($p->isCustom())<li>Price set with the platform team</li>
              @elseif($p->pricing === 'per_student' && $p->min_price > 0)<li>Minimum ₹{{ number_format($p->min_price) }} per {{ $p->period === 'yearly' ? 'year' : 'month' }}</li>@endif
            </ul>
            @if($p->isCustom())
              <a class="site-button outline" href="/contact">Talk to us <span aria-hidden="true">→</span></a>
            @else
              <a class="site-button outline" href="/register">Start trial <span aria-hidden="true">→</span></a>
            @endif
          </article>
        @empty
          <p>Plans are being prepared. You can still <a href="/register">create an account</a>.</p>
        @endforelse
      </div>
    </div>
  </section>
  <section id="faq" class="site-section faq-section">
    <div class="site-wrap">
      <div class="section-heading"><div class="section-kicker-site">Help centre</div>
        <h2>Frequently asked questions.</h2><p>Answers to common questions about ALTIORA.</p></div>
      @include('partials.faq-list', ['faqs' => array_slice(config('marketing.faqs'), 0, 4)])
      <a class="text-link" href="/faq">View all FAQs →</a>
    </div>
  </section>
  <section class="closing-section">
    <div class="site-wrap">
      <div class="closing-card">
        <div><div class="section-kicker-site">Get started</div><h2>Bring your institution together.</h2>
          <p>Create an account and set up your institution in a few steps.</p></div>
        <a class="site-button light" href="/register">Create your account <span aria-hidden="true">→</span></a>
      </div>
    </div>
  </section>
</main>
@include('partials.public-footer')
</body>
</html>
