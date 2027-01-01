<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') • SiapCPNS</title>
<link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body>
<header><nav class="wrap row">
<a class="brand" href="{{ route('home') }}"><svg width="35" height="35" viewBox="0 0 36 36" aria-hidden="true"><rect width="36" height="36" rx="11" fill="#1359d6"/><path d="M8 18l7 7 13-15M9 11h7" stroke="white" stroke-width="4" fill="none" stroke-linecap="round"/></svg>Siap<span>CPNS</span></a>
@yield('nav')
</nav></header>
<main class="wrap">@yield('body')</main>
<footer class="wrap">SiapCPNS · Latihan mandiri, tidak berafiliasi dengan BKN</footer>
</body></html>
