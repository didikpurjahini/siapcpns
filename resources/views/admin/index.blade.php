@extends('layout')
@section('title','Dashboard admin')
@section('body')
<h1>Dashboard admin</h1>
<p class="pill">{{ $users }} peserta · {{ $completed }} ujian selesai · {{ $packages->count() }} paket</p>
<form class="card stack" method="post" action="/admin/paket">@csrf
<h3>Buat paket ujian</h3>
<label>Nama paket<input name="name" required maxlength="120" value="{{ old('name') }}"></label>
<label>Sumber soal<select name="source"><option value="">Mulai dengan paket kosong</option>
@foreach($packages as $p)<option value="{{ $p->id }}">Salin {{ $p->name }}</option>@endforeach
</select></label>
<button>Buat draf</button>
</form>
<h2>Paket ujian</h2>
@foreach($packages as $p)
<section class="card row entry"><div><strong>{{ $p->name }}</strong><br><small>{{ $p->published ? 'Aktif' : 'Nonaktif' }} · {{ $counts[$p->id] ?? 0 }}/110 soal</small></div>
<a href="/admin/paket/{{ $p->id }}">Kelola →</a></section>
@endforeach
@endsection
