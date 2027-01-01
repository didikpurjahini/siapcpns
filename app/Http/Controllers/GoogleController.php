<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleController extends Controller
{
    private function provider()
    {
        return Socialite::driver('google')->setScopes(['openid', 'email'])->enablePKCE();
    }

    public function start(Request $request)
    {
        $request->session()->forget('google_pending');
        if (!config('services.google.client_id') || !config('services.google.client_secret')) {
            return $this->fail('Login Google belum diaktifkan. Silakan masuk dengan email.');
        }

        return $this->provider()->with(['prompt'=>'select_account'])->redirect();
    }

    public function callback(Request $request)
    {
        if ($request->has('error') || !$request->filled('code') || !is_string($request->input('code'))) {
            return $this->fail('Login Google dibatalkan atau tidak lengkap. Silakan coba lagi.');
        }
        try {
            // Socialite checks the one-time session state before exchanging the code.
            $google = $this->provider()->user();
        } catch (InvalidStateException) {
            return $this->fail('Sesi Google tidak cocok. Mulai lagi dari halaman masuk di tab ini.');
        } catch (\Throwable $error) {
            // Provider exception messages can contain OAuth credentials.
            logger()->warning('Google sign-in failed', ['type'=>get_class($error)]);
            return $this->fail('Google belum dapat dihubungi atau konfigurasi OAuth tidak cocok. Coba lagi atau gunakan kata sandi.');
        }

        $id = (string) $google->getId();
        $email = strtolower(trim((string) $google->getEmail()));
        if (($google->getRaw()['email_verified'] ?? false) !== true ||
            !preg_match('/^[0-9]{1,191}$/D', $id) || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email)>191) {
            return $this->fail('Gunakan akun Google dengan email yang sudah terverifikasi.');
        }

        $linked = User::where('google_id', $id)->first();
        if ($linked) {
            return $this->signIn($request, $linked);
        }

        $existing = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($existing?->google_id) {
            return $this->fail('Email ini sudah terhubung ke akun Google lain.');
        }

        $request->session()->regenerate();
        $request->session()->put('google_pending', [
            'id'=>$id, 'email'=>$email, 'user_id'=>$existing?->id, 'expires'=>time()+600,
            'nonce'=>Str::random(40),
        ]);
        return redirect()->route('google.confirm');
    }

    public function confirm(Request $request)
    {
        $pending = $request->session()->get('google_pending');
        if (!$pending || $pending['expires'] <= time()) {
            return $this->fail('Sesi konfirmasi berakhir. Silakan masuk dengan Google lagi.');
        }
        return response()->view('google-confirm', [
            'email'=>$pending['email'], 'link'=>$pending['user_id'] !== null, 'nonce'=>$pending['nonce'],
        ])->header('Cache-Control', 'no-store');
    }

    public function complete(Request $request)
    {
        $pending = $request->session()->get('google_pending');
        if (!$pending || $pending['expires'] <= time() || $pending['nonce'] !== $request->input('nonce')) {
            return $this->fail('Sesi konfirmasi berubah atau berakhir. Silakan mulai lagi.');
        }

        try {
            if ($pending['user_id'] !== null) {
                $password = $request->validate(['password'=>'required|string|max:256'])['password'];
                $user = User::find($pending['user_id']);
                if (!$user || strtolower($user->email) !== $pending['email'] || $user->google_id !== null) {
                    return $this->fail('Data akun berubah. Silakan masuk kembali.');
                }
                if (!Hash::check($password, $user->password)) {
                    return redirect()->route('google.confirm')->withErrors(['password'=>'Kata sandi SiapCPNS salah. Akun belum dihubungkan.']);
                }
                $updated = User::whereKey($user->id)->whereNull('google_id')
                    ->where('email',$user->email)->where('password',$user->password)
                    ->update(['google_id'=>$pending['id']]);
                if (!$updated) {
                    return $this->fail('Data akun berubah. Silakan masuk kembali.');
                }
                $user->refresh();
            } else {
                $name = $request->validate(['name'=>'required|string|max:60'])['name'];
                $user = new User(['name'=>$name, 'email'=>$pending['email'], 'password'=>Str::random(64)]);
                $user->google_id = $pending['id'];
                $user->is_admin = false;
                $user->save();
            }
        } catch (UniqueConstraintViolationException) {
            return $this->fail('Akun sudah terdaftar. Silakan masuk kembali.');
        }
        return $this->signIn($request, $user);
    }

    private function signIn(Request $request, User $user)
    {
        $request->session()->forget('google_pending');
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->intended($user->is_admin ? '/admin' : '/');
    }

    private function fail(string $message)
    {
        session()->forget(['google_pending','state','code_verifier']);
        return redirect()->route('login')->withErrors(['google'=>$message]);
    }
}
