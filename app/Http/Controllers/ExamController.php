<?php

namespace App\Http\Controllers;

use App\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ExamController extends Controller
{
    private function current(): ?array
    {
        $exam = session('exam');
        if ($exam && time() >= $exam['end']) {
            $this->close($exam);
            return null;
        }
        return $exam;
    }

    private function close(array $exam): void
    {
        $result = Exam::grade($exam);
        $history = session('history', []);
        array_unshift($history, [
            'date' => now('Asia/Jakarta')->format('d/m/Y H:i'),
            'total' => $result['total'],
            'scores' => $result['scores'],
        ]);
        session(['history' => array_slice($history, 0, 10), 'result' => $result]);
        session()->forget('exam');
    }

    public function home()
    {
        $active = $this->current();
        return view('home', ['active' => $active, 'history' => session('history', [])]);
    }

    public function start()
    {
        if (!$this->current()) {
            session(['exam' => [
                'id' => Str::uuid()->toString(), 'questions' => Exam::questions(),
                'answers' => [], 'flags' => [], 'end' => time() + 6000, 'index' => 0,
            ]]);
        }
        return redirect()->route('exam');
    }

    public function show()
    {
        $exam = $this->current();
        if (!$exam) {
            return redirect()->route('result');
        }
        $exam['questions'] = array_map(fn ($q) => array_intersect_key($q, array_flip(['section', 'prompt', 'choices'])), $exam['questions']);
        $exam['remaining'] = $exam['end'] - time();
        return response()->view('exam', compact('exam'))->header('Cache-Control', 'no-store');
    }

    public function save(Request $request)
    {
        $exam = $this->current();
        if (!$exam || $exam['id'] !== $request->input('id')) {
            return response()->json(['expired' => true], 409);
        }
        $data = $request->validate([
            'index' => 'required|integer|between:0,109',
            'choice' => 'present|nullable|integer|between:0,4',
            'flag' => 'required|boolean',
        ]);
        $i = (int) $data['index'];
        $exam['index'] = $i;
        $exam['answers'][$i] = $data['choice'] === null ? null : (int) $data['choice'];
        $exam['flags'][$i] = (bool) $data['flag'];
        session(['exam' => $exam]);
        return response()->json(['remaining' => $exam['end'] - time()]);
    }

    public function finish(Request $request)
    {
        $exam = $this->current();
        if ($exam && $exam['id'] === $request->input('id')) {
            $this->close($exam);
        }
        return redirect()->route('result');
    }

    public function result()
    {
        if ($this->current()) {
            return redirect()->route('exam');
        }
        return session()->has('result') ? view('result', session('result')) : redirect()->route('home');
    }
}
