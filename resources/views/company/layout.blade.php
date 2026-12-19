<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Company workspace') · ALTIORA</title>
@include('partials.favicon')
<link rel="stylesheet" href="/css/company.css?v=1">
@include('partials.theme-head')@stack('styles')</head><body class="company-workspace">
@php($companyCan = fn ($p) => \App\Support\CompanyPermissions::allows(auth()->user(), $p))
<header class="co-header">
  <a class="co-brand" href="/company"><span>A</span><div>ALTIORA<small>Company workspace</small></div></a>
  <div class="co-user">@include('partials.theme-toggle')<span>{{ auth()->user()->name }} · {{ auth()->user()->role === 'superadmin' ? 'Administrator' : ucfirst(auth()->user()->company_department ?? 'Staff') }}</span>
  <form method="post" action="/logout">@csrf<button class="secondary">Sign out</button></form></div>
</header>
<nav class="co-nav" aria-label="Company navigation">
  <a class="{{ request()->is('company') ? 'selected' : '' }}" href="/company">Overview</a>
  @if($companyCan('leads.view'))<a class="{{ request()->is('company/leads*') ? 'selected' : '' }}" href="/company/leads">Sales leads</a>@endif
  @if($companyCan('institutions.view'))<a class="{{ request()->is('company/institutions*') ? 'selected' : '' }}" href="/company/institutions">Institutions</a>@endif
  @if($companyCan('payments.view'))<a class="{{ request()->is('company/payments*') ? 'selected' : '' }}" href="/company/payments">Payments</a>@endif
  @if($companyCan('payments.view'))<a class="{{ request()->is('company/invoices*') ? 'selected' : '' }}" href="/company/invoices">Invoices</a>@endif
  @if($companyCan('support.view'))<a class="{{ request()->is('company/support*') ? 'selected' : '' }}" href="/company/support">Support</a>@endif
  @if(auth()->user()->role === 'superadmin')<a class="{{ request()->is('company/staff*') ? 'selected' : '' }}" href="/company/staff">Employees</a><a href="/super">Platform admin ↗</a>@endif
</nav>
<main class="co-main">
  @if(session('ok'))<div class="notice success" role="status">{{ session('ok') }}</div>@endif
  @if($errors->any())<div class="notice error" role="alert"><strong>Please check these fields</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
  @yield('content')
</main>
@stack('scripts')
</body></html>
