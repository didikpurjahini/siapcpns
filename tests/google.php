<?php

use App\Http\Controllers\GoogleController;
use App\Models\User;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config([
    'database.default'=>'test',
    'database.connections.test'=>['driver'=>'sqlite', 'database'=>':memory:', 'prefix'=>''],
    'session.driver'=>'array',
    'services.google'=>['client_id'=>'test-id','client_secret'=>'mock-secret','redirect'=>'https://example.org/auth/google/callback'],
]);
foreach (['2027_01_01_000001_create_skd','2027_01_02_000001_link_google_accounts'] as $file) {
    (require database_path("migrations/$file.php"))->up();
}
session()->start();
$controller = new GoogleController();

function verifyGoogle(bool $ok, string $description): void
{
    if (!$ok) throw new RuntimeException($description);
    echo "OK $description\n";
}

function simulateGoogle(string $sub, string $email, bool $verified=true, bool $validState=true): void
{
    global $controller;
    Socialite::getFacadeRoot()->forgetDrivers();
    $provider = Socialite::driver('google');
    $start = Request::create('/auth/google');
    $start->setLaravelSession(session()->driver());
    $provider->setRequest($start);
    $url = $controller->start($start)->getTargetUrl();
    parse_str(parse_url($url, PHP_URL_QUERY), $query);
    if ($query['scope'] !== 'openid email' || empty($query['code_challenge']) || empty($query['state']) ||
        $query['redirect_uri'] !== 'https://example.org/auth/google/callback') {
        throw new RuntimeException('Invalid OAuth URL');
    }
    $mock = new MockHandler([
        new Response(200, [], json_encode(['access_token'=>'mock-access'])),
        new Response(200, [], json_encode(['sub'=>$sub,'email'=>$email,'email_verified'=>$verified])),
    ]);
    $callback = Request::create('/auth/google/callback','GET',[
        'code'=>'mock-code', 'state'=>$validState ? $query['state'] : 'wrong',
    ]);
    $callback->setLaravelSession(session()->driver());
    $provider->setRequest($callback)->setHttpClient(new Client(['handler'=>$mock]));
    $controller->callback($callback);
    if ($mock->count() !== ($validState ? 0 : 2)) throw new RuntimeException('Unexpected token request');
}

function completeGoogle(array $data)
{
    global $controller;
    $request = Request::create('/auth/google/konfirmasi','POST',$data+['nonce'=>session('google_pending.nonce')]);
    $request->setLaravelSession(session()->driver());
    return $controller->complete($request);
}

simulateGoogle('101','new@example.org',true,false);
verifyGoogle(!session()->has('google_pending') && Auth::guest(),'state salah ditolak sebelum pertukaran kode');
simulateGoogle('101','new@example.org',false);
verifyGoogle(!session()->has('google_pending') && Auth::guest(),'email belum terverifikasi ditolak');
simulateGoogle('101','new@example.org');
session(['google_pending.expires'=>time()-1]);
completeGoogle(['name'=>'Test']);
verifyGoogle(Auth::guest() && !User::count(),'konfirmasi kedaluwarsa ditolak');
simulateGoogle('101','new@example.org');
completeGoogle(['name'=>'Tester','is_admin'=>true,'email'=>'other@example.org']);
verifyGoogle(Auth::user()?->email==='new@example.org' && !Auth::user()->is_admin,'peserta baru memakai email terverifikasi dan tanpa hak admin');
$uid = Auth::id();
Auth::logout();
simulateGoogle('101','new@example.org');
verifyGoogle(Auth::id()===$uid && User::count()===1,'login ulang berdasarkan ID Google');
Auth::logout();
simulateGoogle('103','new@example.org');
verifyGoogle(Auth::guest() && !session()->has('google_pending'),'identitas Google berbeda tidak mengambil alih email terhubung');
$admin = new User(['email'=>'admin@example.org','name'=>'Admin','password'=>'test-admin-pass']);
$admin->is_admin = true;
$admin->save();
simulateGoogle('102','admin@example.org');
completeGoogle(['password'=>'wrong']);
verifyGoogle(Auth::guest() && !$admin->refresh()->google_id,'kata sandi salah tidak menautkan admin');
$response = completeGoogle(['password'=>'test-admin-pass']);
verifyGoogle(Auth::id()===$admin->id && $admin->refresh()->google_id==='102' && str_ends_with($response->getTargetUrl(),'/admin'),'penautan akun admin mempertahankan ID dan peran');
Auth::logout();
verifyGoogle(Auth::attempt(['email'=>$admin->email,'password'=>'test-admin-pass']),'login kata sandi tetap berfungsi');
