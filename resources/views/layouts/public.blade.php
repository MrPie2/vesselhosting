<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($post) ? ($post->seo_title ?: $post->title) : (isset($type) ? ucfirst($type) : ($title ?? 'Vessel Host')) }} · Vessel Host</title>
    @stack('head')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ url('/assets/css/vesselhost.css') }}?v={{ filemtime(public_path('assets/css/vesselhost.css')) }}">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-vh sticky-top">
  <div class="container py-2">
    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
      <span class="feature-icon" style="width:40px;height:40px;border-radius:12px"><i class="bi bi-water"></i></span>
      <span>Vessel <span class="text-vh">Host</span></span>
    </a>
    <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div id="nav" class="collapse navbar-collapse">
      <ul class="navbar-nav mx-auto gap-lg-2">
        <li><a class="nav-link" href="#features">Features</a></li>
        <li><a class="nav-link" href="#domains">Domains</a></li>
        <li><a class="nav-link" href="#hosting">Hosting</a></li>
        <li><a class="nav-link" href="#deploy">Deploy</a></li>
        <li><a class="nav-link" href="{{ route('content.index','blog') }}">Blog</a></li>
        <li><a class="nav-link" href="{{ route('content.index','news') }}">News</a></li>
        <li><a class="nav-link" href="{{ route('content.index','knowledgebase') }}">Knowledgebase</a></li>
      </ul>
      <div class="d-flex gap-2">
        @auth <a class="btn btn-outline-dark rounded-3" href="{{ route('dashboard.home') }}">Dashboard</a>
        @else <a class="btn btn-outline-dark rounded-3" href="{{ route('login') }}">Login</a>
        <a class="btn btn-vh" href="{{ route('register') }}">Get Started</a> @endauth
      </div>
    </div>
  </div>
</nav>
@yield('content')
@include('partials.footer')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ url('/assets/js/app.js') }}?v={{ filemtime(public_path('assets/js/app.js')) }}" defer></script>
</body>
</html>