@extends('layout')
@section('title','Ranking nasional')
@section('body')
<section class="hero"><div class="copy"><div class="tag">PAPAN PERINGKAT</div>
<h1>Ranking nasional</h1>
<p>Skor terbaik setiap peserta SiapCPNS per paket. Skor sama mendapat peringkat sama.</p>
<form><select name="paket" aria-label="Paket" onchange="this.form.submit()">
@foreach($packages as $p)<option value="{{ $p->id }}" @selected($selected==$p->id)>{{ $p->name }}</option>@endforeach
</select></form>
</div></section>
<h2>{{ $rank ? "Peringkatmu #$rank · $own poin" : 'Belum ada peringkat untukmu' }}</h2>
<section class="card">
<div class="leader"><b>Posisi</b><b>Peserta ({{ $list->total() }})</b><b>Skor</b></div>
@forelse($list as $row)
<div class="leader {{ $row->user_id == auth()->id() ? 'answered' : '' }}"><strong>#{{ $row->position_no }}</strong><span>{{ $row->name }}</span><b>{{ $row->score }}</b></div>
@empty
<p>Belum ada peserta yang menyelesaikan paket ini.</p>
@endforelse
{{ $list->links('pagination::simple-default') }}
</section>
@endsection
