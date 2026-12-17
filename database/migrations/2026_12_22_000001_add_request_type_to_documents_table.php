<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Type of a Request for Personnel (RFP): renewal, replacement or new_vacancy.
     * RFPs that were filed before this existed stay empty (no type).
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->string('request_type', 20)->nullable()->after('category')->index();
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn('request_type');
        });
    }
};
