<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * accountable    = Permanent Employee
     * co_accountable = Service Contractor
     * Everyone already in the list stays Accountable.
     */
    public function up(): void
    {
        Schema::table('inventory_people', function (Blueprint $table) {
            $table->string('type', 20)->default('accountable')->after('name')->index();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_people', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
