@extends('layout')
@section('title','Editor soal')
@section('body')
<a href="/admin/paket/{{ $package->id }}">← {{ $package->name }}</a>
<h2>{{ $question ? 'Edit soal' : 'Tambah soal' }}</h2>
<form class="card stack" method="post">@csrf
<label>Materi<select name="section">
@foreach(array_keys(App\Exam::SECTIONS) as $s)<option @selected(old('section',$question?->section)===$s)>{{ $s }}</option>@endforeach
</select></label>
<label>Pertanyaan<textarea name="prompt" required>{{ old('prompt',$question?->prompt) }}</textarea></label>
<small>TWK dan TIU menggunakan pilihan pertama sebagai kunci. Untuk TKP, urutkan dari nilai 5 hingga 1. Pilihan diacak saat ujian.</small>
@for($i=0;$i<5;$i++)
<label>Pilihan {{ $i+1 }} · TKP {{ 5-$i }} poin<input name="choices[]" required value="{{ old('choices.'.$i, $question ? json_decode($question->choices)[$i] : '') }}"></label>
@endfor
<label>Pembahasan<textarea name="reason" required>{{ old('reason',$question?->reason) }}</textarea></label>
<button>Simpan soal</button>
@if($question)<button class="danger" name="action" value="delete" formnovalidate onclick="return confirm('Hapus soal ini?')">Hapus soal</button>@endif
</form>
@endsection
