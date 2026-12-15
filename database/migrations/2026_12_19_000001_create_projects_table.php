<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('title', 255);
            $table->timestamps();
        });

        // The projects that used to live in config/sed.php become the first rows, so nothing changes on screen.
        $now = now();
        $rows = [];
        foreach (config('sed.projects', []) as $code => $title) {
            $rows[] = ['code' => $code, 'title' => $title, 'created_at' => $now, 'updated_at' => $now];
        }
        if ($rows !== []) {
            DB::table('projects')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
