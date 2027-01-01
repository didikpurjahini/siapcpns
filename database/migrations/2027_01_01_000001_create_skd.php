<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->string('email', 191)->unique();
            $t->string('password');
            $t->boolean('is_admin')->default(false);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120)->unique();
            $t->boolean('published')->default(false);
        });
        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('package_id')->constrained()->cascadeOnDelete();
            $t->string('section', 3);
            $t->text('prompt');
            $t->json('choices');
            $t->text('reason');
        });
        Schema::create('attempts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('package_id')->constrained();
            $t->unsignedBigInteger('deadline');
            $t->unsignedBigInteger('finished')->nullable();
            $t->json('state');
            $t->unsignedSmallInteger('total')->nullable();
            $t->json('scores')->nullable();
            $t->index(['user_id', 'finished']);
            $t->index(['package_id', 'user_id', 'total']);
        });

        DB::transaction(function () {
            $id = DB::table('packages')->insertGetId(['name'=>'Paket 01 · SKD Umum', 'published'=>true]);
            foreach (['TWK','TIU','TKP'] as $section) {
                foreach (file(resource_path("soal/$section.txt"), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $row = explode('|', $line);
                    DB::table('questions')->insert([
                        'package_id'=>$id, 'section'=>$section, 'prompt'=>array_shift($row),
                        'reason'=>array_pop($row), 'choices'=>json_encode($row, JSON_THROW_ON_ERROR),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        foreach (['attempts','questions','packages','users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
