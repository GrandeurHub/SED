<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('project_code', 20);
            $table->timestamps();

            $table->unique(['user_id', 'project_code']);
        });

        // Accounts that already exist keep working as before: every Administrator and User
        // starts with access to every project. The Super Administrator can narrow it down afterwards.
        $now = now();
        $rows = [];
        foreach (DB::table('users')->whereIn('role', ['admin', 'user'])->pluck('id') as $userId) {
            foreach (array_keys(config('sed.projects')) as $code) {
                $rows[] = ['user_id' => $userId, 'project_code' => $code, 'created_at' => $now, 'updated_at' => $now];
            }
        }
        if ($rows !== []) {
            DB::table('user_projects')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_projects');
    }
};
