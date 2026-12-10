<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('documents')->where('module', 'project')->where('category', 'moa-loa')->update(['category' => 'legal']);
    }

    public function down(): void
    {
        DB::table('documents')->where('module', 'project')->where('category', 'legal')->update(['category' => 'moa-loa']);
    }
};
