<?php

namespace App\Http\Controllers;

use App\Attempts;
use App\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExamController extends Controller
{
    private function mine()
    {
        return DB::table('attempts')->where('user_id', auth()->id());
    }

    // Called inside a transaction. Always read the owner's latest saved state.
    private function active()
    {
        $row = $this->mine()->whereNull('finished')->lockForUpdate()->first();
        if ($row && time() >= $row->deadline) {
            Attempts::close($row);
            return null;
        }
        return $row;
    }

    public function home()
    {
        $active = auth()->check() ? DB::transaction(fn () => $this->active()) : null;
        $packages = DB::table('packages')->where('published', true)->orderByDesc('id')->get();
        $history = auth()->guest() ? [] : $this->mine()->join('packages','package_id','=','packages.id')
            ->whereNotNull('finished')->orderByDesc('finished')
            ->paginate(10, ['attempts.id','packages.name','finished','scores','total']);
        return view('home', compact('active','history','packages'));
    }

    public function start(Request $request)
    {
        $id = $request->validate(['package'=>'required|integer'])['package'];
        DB::transaction(function () use ($id) {
            DB::table('users')->where('id',auth()->id())->lockForUpdate()->first();
            if ($this->active()) {
                return;
            }
            $package = DB::table('packages')->where('id',$id)->where('published',true)->lockForUpdate()->first();
            abort_unless($package, 404);
            $exam = [
                'id'=>(string) Str::uuid(), 'questions'=>Exam::questions($package->id),
                'answers'=>[], 'flags'=>[], 'end'=>time()+6000, 'index'=>0,
            ];
            DB::table('attempts')->insert([
                'id'=>$exam['id'], 'user_id'=>auth()->id(), 'package_id'=>$id,
                'deadline'=>$exam['end'], 'state'=>json_encode($exam, JSON_THROW_ON_ERROR),
            ]);
        });
        return redirect()->route('exam');
    }

    public function show()
    {
        $row = DB::transaction(fn () => $this->active());
        if (!$row) {
            return redirect()->route('result');
        }
        $exam = json_decode($row->state, true);
        $exam['questions'] = array_map(fn ($q) => array_intersect_key($q, array_flip(['section','prompt','choices'])), $exam['questions']);
        $exam['remaining'] = $row->deadline-time();
        return response()->view('exam', compact('exam'))->header('Cache-Control', 'no-store');
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'id'=>'required|uuid', 'index'=>'required|integer|between:0,109',
            'choice'=>'present|nullable|integer|between:0,4', 'flag'=>'required|boolean',
        ]);
        return DB::transaction(function () use ($data) {
            $row = $this->active();
            if (!$row || $row->id !== $data['id']) {
                return response()->json(['expired'=>true], 409);
            }
            $exam = json_decode($row->state,true);
            $i = $exam['index'] = (int) $data['index'];
            $exam['answers'][$i] = $data['choice'] === null ? null : (int) $data['choice'];
            $exam['flags'][$i] = (bool) $data['flag'];
            $this->mine()->where('id',$row->id)->update(['state'=>json_encode($exam, JSON_THROW_ON_ERROR)]);
            return response()->json(['remaining'=>$row->deadline-time()]);
        });
    }

    public function finish(Request $request)
    {
        $id = $request->validate(['id'=>'required|uuid'])['id'];
        DB::transaction(function () use ($id) {
            $row = $this->mine()->where('id',$id)->whereNull('finished')->lockForUpdate()->first();
            if ($row) {
                Attempts::close($row);
            }
        });
        return redirect()->route('result', $id);
    }

    public function result(?string $id = null)
    {
        if (DB::transaction(fn () => $this->active())) {
            return redirect()->route('exam');
        }
        $row = $this->mine()->whereNotNull('finished')->when($id, fn ($q) => $q->where('id',$id))
            ->orderByDesc('finished')->first();
        abort_if($id && !$row, 404);
        return $row ? view('result', Exam::grade(json_decode($row->state,true)) + ['package'=>$row->package_id]) : redirect('/');
    }

    public function ranking(Request $request)
    {
        Attempts::expire();
        $packages = DB::table('packages')->where('published',true)
            ->orWhereIn('id',DB::table('attempts')->select('package_id'))->orderByDesc('id')->get();
        $selected = $request->integer('paket') ?: $packages->first()?->id;
        $best = DB::table('attempts')->join('users','users.id','=','attempts.user_id')
            ->where('package_id',$selected)->whereNotNull('finished')->where('is_admin',false)
            ->groupBy('user_id','users.name')->selectRaw('user_id, users.name, MAX(total) AS score');
        $scores = DB::query()->fromSub($best,'best');
        $own = (clone $scores)->where('user_id',auth()->id())->value('score');
        $rank = is_null($own) ? null : 1 + (clone $scores)->where('score','>',$own)->count();
        $list = $scores->selectRaw('best.*, RANK() OVER (ORDER BY score DESC) AS position_no')
            ->orderByDesc('score')->orderBy('user_id')->paginate(30)->withQueryString();
        return view('ranking',compact('packages','selected','list','own','rank'));
    }
}
