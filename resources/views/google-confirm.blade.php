@extends('layout')
@section('title','Konfirmasi Google')
@section('body')
<form class="card stack narrow" method="post" action="{{ route('google.confirm') }}">
@csrf
<input type="hidden" name="nonce" value="{{ $nonce }}">
<h2>{{ $link ? 'Hubungkan akun lama' : 'Lengkapi akun peserta' }}</h2>
<strong>{{ $email }}</strong>
@if($link)
<div>Email ini sudah terdaftar. Masukkan kata sandi SiapCPNS satu kali untuk menghubungkan akun dan mempertahankan riwayat ujian.</div>
<label>Kata sandi SiapCPNS<input type="password" name="password" autocomplete="current-password" required></label>
<small>Jangan masukkan kata sandi Google di sini.</small>
@else
<label>Nama tampilan<input name="name" maxlength="60" value="{{ old('name') }}" required></label>
<small>Nama ini muncul di ranking nasional. Kamu boleh memakai nama samaran. Untuk masuk lagi, gunakan akun Google yang sama.</small>
@endif
<button>{{ $link ? 'Hubungkan dan masuk' : 'Buat akun dan masuk' }}</button>
<a href="{{ route('login') }}">Kembali ke halaman masuk</a>
</form>
@endsection
