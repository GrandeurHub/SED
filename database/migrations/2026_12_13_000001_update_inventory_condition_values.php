<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Conditions are now: Serviceable, Unserviceable, Under Repair, For Repair.
     * Old records are mapped: New / Good / Fair => Serviceable, Poor => For Repair.
     */
    public function up(): void
    {
        DB::table('inventory_items')->whereIn('item_condition', ['New', 'Good', 'Fair'])->update(['item_condition' => 'Serviceable']);
        DB::table('inventory_items')->where('item_condition', 'Poor')->update(['item_condition' => 'For Repair']);
    }

    public function down(): void
    {
        DB::table('inventory_items')->where('item_condition', 'Serviceable')->update(['item_condition' => 'Good']);
        DB::table('inventory_items')->where('item_condition', 'For Repair')->update(['item_condition' => 'Poor']);
    }
};
