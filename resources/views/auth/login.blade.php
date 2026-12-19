<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ALTIORA · Sign in</title>@include('partials.favicon')@include('auth._css')<link rel="stylesheet" href="/css/studio-site.css?v=1">@include('partials.theme-head')</head>
<body class="auth-cosmos"><div class="theme-auth-control">@include('partials.theme-toggle')</div>@include('auth._hero')
<div class="box"><form method="post" action="/login">@csrf<div class="mb">@include('partials.brand')</div><h2>Welcome back</h2><p class="sub">Sign in to your account</p>
<div class="validation-summary" data-validation-summary role="alert" hidden><strong>Please fix the following errors</strong><ul></ul></div>
<label class="auth-field">Email address<input name="email" type="email" autocomplete="email" placeholder="Email address" value="{{ old('email') }}" required autofocus></label><label class="auth-field">Password<input name="password" type="password" autocomplete="current-password" placeholder="Password" required></label>
<button>Sign in</button><div class="alt">Institute and company employees can use this sign-in.</div><div class="alt">New to ALTIORA? <a href="/register">Create your institute</a></div><div class="alt"><a href="/" style="font-weight:600">← Back to home</a></div>
<small class="tg">{{ \App\Support\Brand::PARENT }}</small></form></div></body></html>
