@extends('layout')
@section('title','Hasil latihan')
@section('nav')<a href="{{ route('home') }}">Kembali ke beranda</a>@endsection
@section('body')
<section class="hero"><div class="copy">
<div class="tag">HASIL SIMULASI</div>
<h1>{{ $total }} / 550</h1>
<b>{{ $passed ? 'Semua ambang batas terpenuhi' : 'Belum memenuhi semua ambang batas' }}</b>
<p>{{ count(array_filter($review, fn($q) => $q['choice'] !== null)) }} dari 110 soal dijawab · Kebutuhan umum</p>
<a class="btn gold" href="{{ route('home') }}">Latihan lagi →</a> <a class="btn" href="/ranking?paket={{ $package }}">Ranking nasional</a></div></section>
<h2>Skor per materi</h2>
<div class="cards">
@foreach(App\Exam::SECTIONS as $code => [$name,$count,$min])
<section class="card {{ $code }}"><div class="row"><b class="pill">{{ $code }}</b><b>{{ $scores[$code] }} / {{ $count*5 }}</b></div>
<progress value="{{ $scores[$code] }}" max="{{ $count*5 }}"></progress>
{{ $scores[$code] >= $min ? 'Memenuhi' : 'Belum memenuhi' }} ambang {{ $min }}</section>
@endforeach
</div>
<h2>Pembahasan</h2>
<label><input type="checkbox" onchange="document.querySelectorAll('.full').forEach(el=>el.hidden=this.checked)"> Hanya soal dengan nilai di bawah 5</label>
@foreach($review as $q)
<details class="card {{ $q['score'] === 5 ? 'full' : '' }}">
<summary>{{ $loop->iteration }} · {{ $q['section'] }} · {{ $q['score'] }}/5 &nbsp; <span class="review-prompt">{{ $q['prompt'] }}</span></summary>
@if($q['choice'] === null)<p>Tidak dijawab</p>@endif
@foreach($q['choices'] as $i => $answer)
<p class="{{ $q['points'][$i]===5 ? 'best' : '' }}">{{ chr(65+$i) }}. {{ $answer }} ({{ $q['points'][$i] }} poin) {{ $q['choice'] === $i ? '← Jawabanmu' : '' }}</p>
@endforeach
<b>Pembahasan</b> · {{ $q['reason'] }}
</details>
@endforeach
@endsection
