<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $seen = [];
            foreach (['02','03','04','05','06'] as $number) {
                $path = resource_path("soal/seri-a/$number.json");
                $package = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
                $title = "Paket $number · SKD 2026 Seri A";
                $name = $title;
                for ($i = 2; DB::table('packages')->where('name', $name)->exists(); $i++) {
                    $name = "$title ($i)";
                }
                $id = DB::table('packages')->insertGetId(['name'=>$name, 'published'=>true]);
                $rows = [];
                foreach (['TWK'=>30, 'TIU'=>35, 'TKP'=>45] as $section=>$count) {
                    if (count($package[$section] ?? []) !== $count) {
                        throw new RuntimeException("Jumlah soal $number $section salah.");
                    }
                    foreach ($package[$section] as $index=>$row) {
                        $choices = array_slice($row, 1, 5);
                        if (count($row) !== 7 || count(array_unique($choices)) !== 5 ||
                            in_array('', array_map('trim', $row), true) || isset($seen[$row[0]])) {
                            throw new RuntimeException("Periksa soal $number $section indeks $index.");
                        }
                        $seen[$row[0]] = true;
                        $rows[] = [
                            'package_id'=>$id, 'section'=>$section, 'prompt'=>$row[0],
                            'choices'=>json_encode($choices, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                            'reason'=>$row[6],
                        ];
                    }
                }
                foreach (array_chunk($rows, 25) as $batch) {
                    DB::table('questions')->insert($batch);
                }
            }
        });
    }

    public function down(): void
    {
        // Imported packages may now have edits, attempts and rankings.
        throw new RuntimeException('Impor tidak dapat dibatalkan otomatis. Nonaktifkan paket melalui dashboard admin.');
    }
};
