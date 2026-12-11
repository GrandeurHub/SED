<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_people', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        // Start with the people that used to be fixed in config/sed.php.
        $now = now();
        DB::table('inventory_people')->insert(
            collect(config('sed.inventory.accountables', []))
                ->map(fn (string $name) => ['name' => $name, 'created_at' => $now, 'updated_at' => $now])
                ->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_people');
    }
};
