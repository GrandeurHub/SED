<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_contractors', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 100);
            $table->string('middle_initial', 10)->nullable();
            $table->string('last_name', 100);
            $table->string('id_number', 50)->unique();
            $table->timestamps();
        });

        Schema::create('contract_positions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::table('documents', function (Blueprint $table) {
            // Plain columns (no foreign key): the controllers clear the link when a contractor is deleted,
            // and the contractor_name column keeps the name that was on the file.
            $table->unsignedBigInteger('service_contractor_id')->nullable()->index()->after('contractor_name');
            $table->string('position', 100)->nullable()->after('service_contractor_id');
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['service_contractor_id']);
            $table->dropColumn(['service_contractor_id', 'position']);
        });

        Schema::dropIfExists('contract_positions');
        Schema::dropIfExists('service_contractors');
    }
};
