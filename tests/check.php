<?php

use App\Exam;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Http\Controllers\ExamController;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function check(bool $ok, string $name): void
{
    if (!$ok) {
        throw new RuntimeException($name);
    }
    echo "OK $name\n";
}

$controller = new ExamController();
config(['database.default'=>'test','database.connections.test'=>['driver'=>'sqlite','database'=>':memory:','prefix'=>'']]);
(require database_path('migrations/2027_01_01_000001_create_skd.php'))->up();
$alice = User::create(['name'=>'A','email'=>'a@example.org','password'=>'sample-password']);
$bob = User::create(['name'=>'B','email'=>'b@example.org','password'=>'sample-password']);
auth()->login($alice);
$start = Request::create('/mulai','POST',['package'=>1]);
$controller->start($start);
$controller->start($start);
check(DB::table('attempts')->count()===1, 'satu ujian aktif');
$exam = json_decode(DB::table('attempts')->value('state'),true);
$save = Request::create('/jawaban','POST',['id'=>$exam['id'],'index'=>0,'choice'=>0,'flag'=>true]);
auth()->login($bob);
check($controller->save($save)->status()===409, 'isolasi akun');
auth()->login($alice);
check($controller->save($save)->status()===200, 'simpan jawaban');
check(count(array_unique(array_column($exam['questions'], 'prompt'))) === 110, '110 soal unik');
check(Exam::grade($exam)['total'] === 0, 'kosong');
foreach ($exam['questions'] as $i => $q) {
    $exam['answers'][$i] = array_search(5, $q['points'], true);
}
$result = Exam::grade($exam);
check($result['total'] === 550 && $result['passed'], 'skor maksimal');
foreach ($exam['questions'] as $i => $q) {
    $score = match(true) {
        $i < 13, $i >= 30 && $i < 46, $i >= 65 && $i < 98 => 5,
        $i === 98 => 1,
        default => 0,
    };
    $exam['answers'][$i] = $score ? array_search($score, $q['points'], true) : null;
}
$result = Exam::grade($exam);
check($result['scores'] === ['TWK'=>65, 'TIU'=>80, 'TKP'=>166] && $result['passed'], 'tepat ambang');
$exam['answers'][98] = null;
check(!Exam::grade($exam)['passed'], 'TKP kurang satu');
$exam['end'] = time()-1;
DB::table('attempts')->update(['state'=>json_encode($exam),'deadline'=>$exam['end']]);
$response = $controller->save($save);
check($response->status() === 409 && DB::table('attempts')->value('total') === 310, 'batas waktu dan penolakan jawaban terlambat');
foreach ([$alice,$bob] as $user) {
    auth()->login($user);
    $controller->start($start);
    DB::table('attempts')->whereNull('finished')->update(['state'=>json_encode($exam),'deadline'=>time()-1]);
}
$board = $controller->ranking(Request::create('/ranking'))->getData();
check($board['rank'] === 1 && $board['list']->total() === 2 && $board['list'][1]->position_no === 1, 'ranking seri dan satu entri per akun');

$before = DB::table('attempts')->count();
$custom = DB::table('packages')->insertGetId(['name'=>'Paket 02 · SKD 2026 Seri A','published'=>false]);
$series = require database_path('migrations/2027_01_01_000002_import_skd_series_a.php');
$series->up();
check(DB::table('questions')->distinct()->count('prompt') === 660, '660 pertanyaan berbeda termasuk paket awal');
check(DB::table('attempts')->count() === $before && DB::table('users')->count()===2, 'riwayat dan peserta tetap ada');
check(!DB::table('packages')->find($custom)->published &&
    !DB::table('questions')->where('package_id',$custom)->exists(), 'draf bernama sama tidak diubah');
$ids = DB::table('packages')->where('published',true)->where('id','>',1)->pluck('id');
check(count($ids)===5, 'lima paket baru aktif');
foreach ($ids as $id) {
    $items = Exam::questions($id);
    $answers = [];
    foreach ($items as $i=>$item) {
        $points = $item['points'];
        $answers[$i] = array_search(5, $points, true);
        sort($points);
        if ($points !== ($item['section'] === 'TKP' ? [1,2,3,4,5] : [0,0,0,0,5])) {
            throw new RuntimeException('Bobot salah');
        }
    }
    $grade = Exam::grade(['questions'=>$items, 'answers'=>$answers]);
    check($grade['scores']===['TWK'=>150,'TIU'=>175,'TKP'=>225], "bobot dan skor paket ID $id");
}

$advanced = require database_path('migrations/2027_01_01_000003_import_advanced_skd.php');
$custom2 = DB::table('packages')->insertGetId(['name'=>'Paket 07 · SKD Lanjutan 2026/2027','published'=>false]);
$last = json_decode(file_get_contents(resource_path('soal/seri-b/16.json')), true);
$dup = DB::table('questions')->insertGetId([
    'package_id'=>$custom2, 'section'=>'TKP', 'choices'=>json_encode(array_slice($last['TKP'][44],1,5)),
    'prompt'=>"  ".mb_strtoupper($last['TKP'][44][0])."!!", 'reason'=>'Pengujian benturan',
]);
$rejected = false;
try {
    $advanced->up();
} catch (RuntimeException $exception) {
    $rejected = str_contains($exception->getMessage(), "sama dengan ID $dup");
}
check($rejected && DB::table('questions')->count() === 661 && DB::table('packages')->where('id','>',$custom2)->count() === 0, 'duplikat di akhir membatalkan seluruh impor');
DB::table('questions')->where('id',$dup)->delete();
$advanced->up();
$advancedIds = DB::table('packages')->where('id','>',$custom2)->where('published',true)->pluck('id');
check($advancedIds->count()===10 && !DB::table('packages')->find($custom2)->published, 'sepuluh paket lanjutan dan draf tetap terpisah');
check(DB::table('questions')->distinct()->count('prompt')===1760, '1.760 teks pertanyaan berbeda');
foreach ($advancedIds as $id) {
    $exam = ['questions'=>Exam::questions($id),'answers'=>[]];
    foreach ($exam['questions'] as $index=>$item) {
        $exam['answers'][$index] = array_search(5,$item['points'],true);
        $points = $item['points'];
        sort($points);
        if ($points !== ($item['section']==='TKP' ? [1,2,3,4,5] : [0,0,0,0,5])) {
            throw new RuntimeException("Bobot paket $id tidak valid");
        }
    }
    check(count($exam['questions'])===110 && Exam::grade($exam)['total']===550, "paket lanjutan ID $id");
}
check(DB::table('attempts')->count()===$before && DB::table('users')->count()===2, 'impor lanjutan menjaga riwayat dan akun');
