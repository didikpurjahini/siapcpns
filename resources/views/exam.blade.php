@extends('layout')
@section('title','Ruang ujian')
@section('nav')<b id="clock" class="pill" role="timer"></b>@endsection
@section('body')
<div class="room">
<section class="card paper">
<div class="row"><b class="pill" id="topic"></b><span id="counter"></span></div>
<h2 id="prompt"></h2>
<div id="choices"></div>
<div class="row actions"><label><input type="checkbox" id="flag"> Ragu-ragu</label><button id="reset" class="link">Hapus jawaban</button></div>
<div class="row"><button id="prev" class="outline">← Sebelumnya</button><button id="next">Berikutnya →</button></div>
<p id="status" role="status"></p><button id="retry" hidden>Coba simpan lagi</button>
</section>
<aside class="card">
<div class="row"><b>Navigasi soal</b><small id="answered"></small></div>
<progress id="progress" max="110"></progress>
<small><span class="best">● Dijawab</span> &nbsp; <span style="color:#955500">● Ragu-ragu</span> &nbsp; ○ Kosong</small>
<div id="numbers"></div>
<button id="done">Selesaikan ujian</button>
</aside>
</div>
<dialog id="confirm"><h2>Selesaikan ujian?</h2><p id="summary"></p><p>Jawaban tidak dapat diubah setelah dikirim.</p>
<form action="{{ route('finish') }}" method="post" class="row" id="submitExam">@csrf
<input type="hidden" name="id" value="{{ $exam['id'] }}">
<button type="button" id="cancel" class="outline">Kembali</button><button>Kirim jawaban</button>
</form></dialog>
<script>
const exam = {{ Js::from($exam) }};
const saveUrl = {{ Js::from(route('save')) }};
const resultUrl = {{ Js::from(route('result')) }};
</script>
<script src="{{ asset('exam.js').'?v=3' }}"></script>
@endsection
