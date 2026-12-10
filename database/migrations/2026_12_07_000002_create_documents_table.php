<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('module', 20)->index();          // project | contract
            $table->string('project_code', 20)->nullable()->index();
            $table->string('category', 30)->index();        // protocol, ppmp, ... | contract, rfp
            $table->string('title');
            $table->string('contractor_name')->nullable()->index();
            $table->unsignedSmallInteger('year')->nullable()->index();
            $table->string('original_name');
            $table->string('path');
            $table->string('extension', 10);
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
