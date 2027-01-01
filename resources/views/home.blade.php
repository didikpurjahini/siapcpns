@extends('layout')
@section('title','Simulasi SKD')
@section('body')
<section class="hero">
<div class="art" aria-hidden="true"></div>
<div class="copy">
<div class="tag">SIMULASI CAT &nbsp; / &nbsp; 2026</div>
<h1>Simulasi SKD CPNS</h1>
<p>Latih kecepatan dan ketepatanmu dalam satu sesi ujian lengkap untuk kebutuhan umum.</p>
<div class="stats"><b>110 soal</b><b>100 menit</b><b>550 poin</b></div>
@guest
<a href="/login" class="btn gold">Masuk untuk latihan →</a>
@else
@if($active)
<a class="btn gold" href="/ujian">Lanjutkan ujian →</a>
@elseif($packages->isNotEmpty())
<form method="post" action="{{ route('start') }}">@csrf
<select name="package" aria-label="Pilih paket ujian">
@foreach($packages as $package)<option value="{{ $package->id }}">{{ $package->name }}</option>@endforeach
</select>
<button class="gold">{{ $active ? 'Lanjutkan ujian' : 'Mulai simulasi' }} &nbsp; →</button>
</form>
@else
Belum ada paket aktif.
@endif
@endguest
</div>
</section>
<h2>Materi ujian</h2>
<div class="cards">
@foreach(App\Exam::SECTIONS as $code => [$name,$count,$min])
<section class="card {{ $code }}">
<div class="row"><strong class="pill">{{ $code }}</strong><small>{{ $count }} soal</small></div>
<h3>{{ $name }}</h3>
<div class="row"><small>Ambang batas</small><b>{{ $min }} / {{ $count*5 }}</b></div>
</section>
@endforeach
</div>
<details class="card"><summary>Petunjuk dan aturan penilaian</summary>
<p>Waktu mulai berjalan setelah kamu menekan Mulai simulasi. Pilih satu jawaban per soal. Tunggu status tersimpan sebelum keluar. Gunakan satu tab dan browser yang sama. Waktu tetap berjalan saat halaman ditutup.</p>
<p>TWK dan TIU bernilai 5 untuk jawaban benar dan 0 jika salah. Pilihan TKP bernilai 1–5. Soal kosong bernilai 0. Setiap bagian punya ambang batas sendiri. Memenuhi ketiganya tidak menjamin lolos SKB.</p>
<p>Soal dan bobot TKP dibuat untuk latihan. Format mengikuti <a href="https://data-jdih.menpan.go.id/dokumen/2026kepmenpanrb674.pdf">KepmenPANRB 674 Tahun 2026</a>.</p></details>
@auth
<h2 id="riwayat">Riwayat · {{ auth()->user()->name }}</h2>
<section class="card">
@forelse($history as $item)
<div class="row entry"><div><b>{{ $item->name }}</b><br>{{ date('d/m/Y H:i',$item->finished) }} WIB<br><small>@foreach(json_decode($item->scores,true) as $key => $value) {{ $key }} {{ $value }} &nbsp; @endforeach</small></div>
<div><b>{{ $item->total }} / 550</b><br>@unless($active)<a href="{{ route('result',$item->id) }}">Pembahasan</a>@endunless</div></div>
@empty
Belum ada hasil. Selesaikan simulasi untuk melihat skor dan pembahasan.
@endforelse
{{ $history->links('pagination::simple-default') }}
</section>
@endauth
@endsection
