<?php

namespace App\Http\Controllers;

use App\Exam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function index()
    {
        $packages = DB::table('packages')->orderByDesc('id')->get();
        $counts = DB::table('questions')->groupBy('package_id')->selectRaw('package_id, COUNT(*) AS n')->pluck('n','package_id');
        $users = DB::table('users')->where('is_admin', false)->count();
        $completed = DB::table('attempts')->whereNotNull('finished')->count();
        return view('admin.index', compact('packages','counts','users','completed'));
    }

    private function package(int $id, bool $lock = false)
    {
        $package = DB::table('packages')->where('id',$id)->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($package,404);
        return $package;
    }

    private function used(int $id): bool
    {
        return DB::table('attempts')->where('package_id',$id)->exists();
    }

    private function questions(int $id)
    {
        return DB::table('questions')->where('package_id',$id);
    }

    public function create(Request $request)
    {
        $data = $request->validate(['name'=>'required|string|max:120|unique:packages,name','source'=>'nullable|integer']);
        $id = DB::transaction(function () use ($data) {
            $id = DB::table('packages')->insertGetId(['name'=>$data['name']]);
            if (!empty($data['source'])) {
                $this->package($data['source'],true);
                foreach ($this->questions($data['source'])->get() as $row) {
                    unset($row->id);
                    $row->package_id = $id;
                    DB::table('questions')->insert((array) $row);
                }
            }
            return $id;
        });
        return redirect("/admin/paket/$id");
    }

    public function edit(int $id)
    {
        $package = $this->package($id);
        $used = $this->used($id);
        $questions = $this->questions($id)->orderBy('id')->get()->groupBy('section');
        return view('admin.edit', compact('package','used','questions'));
    }

    public function update(Request $request, int $id)
    {
        return DB::transaction(function () use ($request,$id) {
            $package = $this->package($id,true);
            $query = DB::table('packages')->where('id',$id);
            if ($request->input('action') === 'delete') {
                abort_if($this->used($id) || $package->published,403);
                $query->delete();
                return redirect('/admin')->with('notice','Draf dihapus.');
            }
            $data = $request->validate([
                'name'=>['required','string','max:120',Rule::unique('packages')->ignore($id)],
                'published'=>'sometimes|boolean',
            ]);
            if ($request->boolean('published')) {
                foreach (Exam::SECTIONS as $code => [, $count]) {
                    if ($this->questions($id)->where('section',$code)->count() !== $count) {
                        return back()->withErrors(['published'=>"Lengkapi $count soal $code terlebih dahulu."]);
                    }
                }
            }
            $query->update(['name'=>$data['name'],'published'=>$request->boolean('published')]);
            return back()->with('notice','Paket disimpan.');
        });
    }

    public function form(int $id, ?int $qid = null)
    {
        $package = $this->package($id);
        abort_if($package->published || $this->used($id),403);
        $question = $qid ? $this->questions($id)->find($qid) : null;
        abort_if($qid && !$question,404);
        return view('admin.form',compact('package','question'));
    }

    public function save(Request $request, int $id, ?int $qid = null)
    {
        return DB::transaction(function () use ($request,$id,$qid) {
            $package = $this->package($id,true);
            abort_if($package->published || $this->used($id),403);
            $row = $this->questions($id)->where('id',$qid);
            abort_if($qid && !$row->exists(),404);
            if ($qid && $request->input('action') === 'delete') {
                $row->delete();
            } else {
                $data = $request->validate([
                    'section'=>['required',Rule::in(array_keys(Exam::SECTIONS))],
                    'prompt'=>'required|string|max:3000','reason'=>'required|string|max:3000',
                    'choices'=>'required|array|list|size:5','choices.*'=>'required|string|distinct|max:1000',
                ]);
                $others = $this->questions($id)->when($qid,fn ($q) => $q->where('id','!=',$qid));
                if ((clone $others)->where('prompt',$data['prompt'])->exists()) {
                    return back()->withInput()->withErrors(['prompt'=>'Soal sudah ada di paket ini.']);
                }
                if ($others->where('section',$data['section'])->count() >= Exam::SECTIONS[$data['section']][1]) {
                    return back()->withInput()->withErrors(['section'=>'Kuota materi sudah penuh.']);
                }
                $data['choices'] = json_encode($data['choices'], JSON_THROW_ON_ERROR);
                if ($qid) {
                    $row->update($data);
                } else {
                    DB::table('questions')->insert($data + ['package_id'=>$id]);
                }
            }
            return redirect("/admin/paket/$id")->with('notice','Bank soal diperbarui.');
        });
    }
}
