<?php

use Dotenv\Dotenv;

if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../vendor/autoload.php';

[$host,$port,$db,$user,$pass] = array_map(fn () => rtrim((string) fgets(STDIN), "\r\n"), range(1,5));
if (!preg_match('/^[a-z0-9.-]+$/iD',$host) || !ctype_digit($port) || $port<1 || $port>65535 ||
    !preg_match('/^[a-z0-9_-]+$/iD',$db) || !$user || !$pass) {
    fwrite(STDERR,"Isian koneksi MySQL tidak lengkap atau tidak valid.\n");
    exit(1);
}
try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",$user,$pass);
    if ($pdo->query('SHOW TABLES')->fetchColumn() !== false) {
        throw new RuntimeException();
    }
} catch (Throwable) {
    fwrite(STDERR,"Periksa akses MySQL dan gunakan database kosong khusus SiapCPNS.\n");
    exit(1);
}
$env = Dotenv::parse(file_get_contents('.env.example'));
$values = array_replace($env, [
    'APP_ENV'=>'production','APP_DEBUG'=>'false','APP_URL'=>'https://siapcpns.tcinovasi.com',
    'APP_KEY'=>'base64:'.base64_encode(random_bytes(32)), 'SESSION_SECURE_COOKIE'=>'true',
    'DB_HOST'=>$host,'DB_PORT'=>$port,'DB_DATABASE'=>$db,'DB_USERNAME'=>$user,'DB_PASSWORD'=>$pass,
]);
$text = '';
foreach ($values as $key=>$value) {
    $text .= $key.'="'.addcslashes($value, "\\\$\"")."\"\n";
}
if (Dotenv::parse($text) !== $values) {
    fwrite(STDERR,"Gagal memvalidasi format konfigurasi.\n");
    exit(1);
}
umask(0077);
$file = fopen('.env','x');
if (!$file || fwrite($file,$text) !== strlen($text)) exit(1);
fclose($file);
