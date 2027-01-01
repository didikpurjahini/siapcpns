<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('skd:admin', function () {
    $email = trim((string) $this->ask('Email akun admin baru'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191 || User::whereEmail($email)->exists()) {
        $this->error('Gunakan email valid yang belum terdaftar.');
        return 1;
    }
    $this->line('Ketik kata sandi lalu tekan Enter. Karakter tidak ditampilkan.');
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $password = (string) $this->secret('Kata sandi admin (12–72 byte)', false);
        $length = strlen($password);
        if ($length < 12 || $length > 72) {
            $this->error(match (true) {
                $length === 0 => 'Kata sandi kosong.',
                $length < 12 => 'Kata sandi terlalu pendek. Gunakan minimal 12 byte.',
                default => 'Kata sandi terlalu panjang. Maksimal 72 byte.',
            });
            continue;
        }
        if ($password !== $this->secret('Ulangi kata sandi', false)) {
            $this->error('Konfirmasi berbeda. Masukkan ulang kedua kata sandi.');
            continue;
        }
        $user = new User(['name'=>'Administrator','email'=>$email,'password'=>$password]);
        $user->is_admin = true;
        $user->save();
        $this->info('Admin dibuat.');
        return 0;
    }
    $this->error('Admin belum dibuat. Jalankan kembali bash install.sh untuk melanjutkan.');
    return 1;
});

Artisan::command('skd:expire', function () {
    App\Attempts::expire();
})->purpose('Hitung hasil ujian yang sudah habis waktu');
