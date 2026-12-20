<!doctype html>
<html lang="en" data-default-theme="dark">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  @include('partials.public-seo', ['schema' => $schema ?? []])
  @include('partials.favicon')
  <link rel="stylesheet" href="/css/product-site.css?v=5">
  @include('partials.theme-head')
  @stack('styles')
  <script src="/js/product-site.js?v=2" defer></script>
</head>
<body class="product-site">
@include('partials.public-nav')
<main id="main">@yield('content')</main>
@include('partials.public-footer')
@stack('scripts')
</body>
</html>
