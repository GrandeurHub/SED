<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->renameColumn('property_number', 'barcode_number');
            $table->renameColumn('assigned_to', 'accountable');
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->string('co_accountable')->nullable()->after('accountable');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn('co_accountable');
        });

        Schema::table('inventory_items', function (Blueprint $table) {
            $table->renameColumn('barcode_number', 'property_number');
            $table->renameColumn('accountable', 'assigned_to');
        });
    }
};
