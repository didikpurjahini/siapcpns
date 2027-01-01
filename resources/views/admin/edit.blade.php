@extends('layout')
@section('title','Kelola paket')
@section('body')
<a href="/admin">← Semua paket</a>
<h2>Pengaturan paket</h2>
<form class="card stack" method="post">@csrf
<label>Nama paket<input name="name" required maxlength="120" value="{{ $package->name }}"></label>
<label><input name="published" value="1" type="checkbox" @checked($package->published)> Aktifkan paket untuk peserta</label>
<button>Simpan paket</button>
@if(!$used && !$package->published)<button class="danger" name="action" value="delete" onclick="return confirm('Hapus draf beserta semua soalnya?')">Hapus draf</button>@endif
</form>
<h2>Bank soal</h2>
@if($used)
<p>Paket sudah pernah dikerjakan. Salin dari dashboard untuk mengubah soal tanpa memengaruhi ranking.</p>
@elseif($package->published)
<p>Nonaktifkan paket sebelum mengubah soal.</p>
@else
<a class="btn" href="/admin/paket/{{ $package->id }}/soal">Tambah soal</a>
@endif
@foreach(App\Exam::SECTIONS as $section => [$label,$limit])
<details class="card"><summary>{{ $label }} · {{ count($questions[$section] ?? []) }}/{{ $limit }}</summary>
@foreach($questions[$section] ?? [] as $q)
<div class="entry"><p>{{ $loop->iteration }}. {{ $q->prompt }}</p>
@if(!$used && !$package->published)<a href="/admin/paket/{{ $package->id }}/soal/{{ $q->id }}">Edit soal</a>@endif
<details><summary>Pilihan dan pembahasan</summary>
@foreach(json_decode($q->choices) as $choice)<p>{{ $section === 'TKP' ? 6-$loop->iteration : ($loop->first ? 5 : 0) }} poin · {{ $choice }}</p>@endforeach
{{ $q->reason }}</details></div>
@endforeach
</details>
@endforeach
@endsection
