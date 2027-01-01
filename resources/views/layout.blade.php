<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') • SiapCPNS</title>
<link rel="stylesheet" href="{{ asset('style.css').'?v=3' }}">
</head>
<body>
<header><nav class="wrap row">
<a class="brand" href="{{ route('home') }}"><svg width="35" height="35" viewBox="0 0 36 36" aria-hidden="true"><rect width="36" height="36" rx="11" fill="#1359d6"/><path d="M8 18l7 7 13-15M9 11h7" stroke="white" stroke-width="4" fill="none" stroke-linecap="round"/></svg>Siap<span>CPNS</span></a>
<div class="row menu">
@hasSection('nav')
@yield('nav')
@else
@auth
@if(auth()->user()->is_admin)<a href="/admin">Admin</a>@endif
<a href="/ranking">Ranking nasional</a>
<a href="/#riwayat">Riwayat</a>
<form action="/keluar" method="post">@csrf<button class="link">Keluar</button></form>
@else
<a href="/login">Masuk</a><a class="btn" href="/daftar">Daftar</a>
@endauth
@endif
</div>
</nav></header>
<main class="wrap">
@if($errors->any())<div class="card error" role="alert">{{ $errors->first() }}</div>@endif
@if(session('notice'))<p class="card best">{{ session('notice') }}</p>@endif
@yield('body')</main>
<footer class="wrap">SiapCPNS · Latihan mandiri, tidak berafiliasi dengan BKN</footer>
</body></html>
