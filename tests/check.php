<?php

use App\Exam;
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
$controller->start();
$exam = session('exam');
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
session(['exam'=>$exam]);
$response = $controller->save(Request::create('/jawaban', 'POST', ['id'=>$exam['id']]));
check($response->status() === 409 && session('result.total') === 310 && !session()->has('exam'), 'batas waktu dan penolakan jawaban terlambat');
