<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('skd:admin', function () {
    $email = trim((string) $this->ask('Email akun admin baru'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191 || User::whereEmail($email)->exists()) {
        $this->error('Gunakan email valid yang belum terdaftar.');
        return 1;
    }
    $password = $this->secret('Kata sandi admin (12–72 byte)');
    if (strlen((string) $password) < 12 || strlen($password) > 72 || $password !== $this->secret('Ulangi kata sandi')) {
        $this->error('Kata sandi tidak sesuai.');
        return 1;
    }
    $user = new User(['name'=>'Administrator','email'=>$email,'password'=>$password]);
    $user->is_admin = true;
    $user->save();
    $this->info('Admin dibuat.');
});

Artisan::command('skd:expire', function () {
    App\Attempts::expire();
})->purpose('Hitung hasil ujian yang sudah habis waktu');
