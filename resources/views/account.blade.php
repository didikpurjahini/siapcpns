@extends('layout')
@section('title','Akun peserta')
@section('body')
<form class="card stack narrow" method="post">
@csrf
<h2>{{ $register ? 'Daftar peserta' : 'Masuk ke SiapCPNS' }}</h2>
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
