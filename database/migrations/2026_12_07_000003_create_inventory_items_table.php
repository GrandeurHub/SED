<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->string('property_number', 60)->nullable()->unique();
            $table->string('item_name')->index();
            $table->string('category', 100)->index();
            $table->string('brand_model', 150)->nullable();
            $table->string('serial_number', 100)->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->string('unit', 30)->nullable();
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->date('date_acquired')->nullable();
            $table->string('supplier')->nullable();
            $table->string('location')->nullable()->index();
            $table->string('assigned_to')->nullable();
            $table->string('project_code', 20)->nullable();
            $table->string('status', 30)->default('Available')->index();
            $table->string('item_condition', 30)->default('Good');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
