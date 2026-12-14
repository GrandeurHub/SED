<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name', 100)->nullable()->after('name');
            $table->string('middle_name', 100)->nullable()->after('first_name');
            $table->string('last_name', 100)->nullable()->after('middle_name');
            // Unique when filled. Accounts that have one can be picked as a service contractor.
            $table->string('id_number', 50)->nullable()->unique()->after('last_name');
        });

        // Existing accounts: the last word becomes the last name, everything before it the first name.
        // Nothing is lost: "name" is kept and still reads exactly as before.
        DB::table('users')->orderBy('id')->each(function ($user) {
            $words = preg_split('/\s+/', trim((string) $user->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($words === []) {
                return;
            }

            $last = count($words) > 1 ? array_pop($words) : null;

            DB::table('users')->where('id', $user->id)->update([
                'first_name' => implode(' ', $words),
                'last_name' => $last,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['id_number']);
            $table->dropColumn(['first_name', 'middle_name', 'last_name', 'id_number']);
        });
    }
};
