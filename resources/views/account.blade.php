@extends('layout')
@section('title','Akun peserta')
@section('body')
<form class="card stack narrow" method="post">
@csrf
<h2>{{ $register ? 'Daftar peserta' : 'Masuk ke SiapCPNS' }}</h2>
@if(config('services.google.client_id') && config('services.google.client_secret'))
<a class="google-login" href="{{ route('google.start') }}">
<svg aria-hidden="true" width="20" height="20" viewBox="0 0 48 48">
<path fill="#EA4335" d="M24 9.5c3.55 0 6.74 1.22 9.25 3.6l6.88-6.87C35.95 2.34 30.51 0 24 0 14.62 0 6.51 5.38 2.56 13.22l8.01 6.22C12.46 13.73 17.76 9.5 24 9.5z"/>
<path fill="#4285F4" d="M47.04 24.55c0-1.57-.14-3.09-.4-4.55H24v9.02h12.92a11.05 11.05 0 0 1-4.79 7.19l7.73 6C44.38 38.03 47.04 31.87 47.04 24.55z"/>
<path fill="#FBBC05" d="M10.57 28.56a14.47 14.47 0 0 1 0-9.12l-8.01-6.22a24.03 24.03 0 0 0 0 21.56z"/>
<path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.8l-7.77-6a14.5 14.5 0 0 1-21.56-7.64l-8.01 6.22C6.51 42.62 14.62 48 24 48z"/>
</svg>
{{ $register ? 'Daftar dengan Google' : 'Masuk dengan Google' }}
</a>
<small class="divider">atau gunakan email</small>
@endif
@if($register)
<label>Nama tampilan<input name="name" maxlength="60" value="{{ old('name') }}" required></label>
<small>Nama ini terlihat oleh peserta lain di ranking nasional. Kamu boleh memakai nama samaran.</small>
@endif
<label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></label>
<label>Kata sandi<input name="password" type="password" minlength="8" maxlength="72" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" required></label>
@if($register)<label>Ulangi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" required></label>@endif
<button>{{ $register ? 'Buat akun' : 'Masuk' }}</button>
<a href="{{ $register ? '/login' : '/daftar' }}">{{ $register ? 'Sudah punya akun? Masuk' : 'Belum punya akun? Daftar' }}</a>
</form>
@endsection
