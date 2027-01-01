<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private function fingerprint(string $prompt): string
    {
        // Preserve arrows, arithmetic operators and shape symbols in figural items.
        $text = preg_replace('/[\s\p{P}\p{Z}]+/u', '', mb_strtolower($prompt, 'UTF-8'));
        return hash('sha256', $text);
    }

    public function up(): void
    {
        DB::transaction(function () {
            $seen = [];
            DB::table('questions')->select('id', 'prompt')->chunkById(250, function ($rows) use (&$seen) {
                foreach ($rows as $row) {
                    $seen[$this->fingerprint($row->prompt)] = "ID $row->id";
                }
            });

            foreach (range(7, 16) as $number) {
                $code = sprintf('%02d', $number);
                $path = resource_path("soal/seri-b/$code.json");
                $bank = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
                $base = "Paket $code · SKD Lanjutan 2026/2027";
                $name = $base;
                for ($i = 2; DB::table('packages')->where('name', $name)->exists(); $i++) {
                    $name = "$base ($i)";
                }
                $id = DB::table('packages')->insertGetId(['name'=>$name, 'published'=>true]);
                $rows = [];
                foreach (['TWK'=>30, 'TIU'=>35, 'TKP'=>45] as $section=>$count) {
                    if (count($bank[$section] ?? []) !== $count) {
                        throw new RuntimeException("Jumlah $section paket $code tidak sesuai.");
                    }
                    foreach ($bank[$section] as $index=>$item) {
                        $label = "$code $section nomor ".($index + 1);
                        if (count($item) !== 7 || !array_is_list($item) || in_array('', array_map('trim', $item), true)) {
                            throw new RuntimeException("Isi soal $label tidak lengkap.");
                        }
                        $key = $this->fingerprint($item[0]);
                        if (isset($seen[$key])) {
                            throw new RuntimeException("Soal $label sama dengan {$seen[$key]}. Impor dibatalkan.");
                        }
                        $seen[$key] = $label;
                        $choices = array_slice($item, 1, 5);
                        if (count(array_unique(array_map('trim', $choices))) !== 5) {
                            throw new RuntimeException("Pilihan ganda berulang pada $label.");
                        }
                        $rows[] = [
                            'package_id'=>$id, 'section'=>$section, 'prompt'=>$item[0],
                            'choices'=>json_encode($choices, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                            'reason'=>$item[6],
                        ];
                    }
                }
                foreach (array_chunk($rows, 20) as $batch) {
                    DB::table('questions')->insert($batch);
                }
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Paket dapat memiliki riwayat ujian. Nonaktifkan melalui dashboard admin.');
    }
};
