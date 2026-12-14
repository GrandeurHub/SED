<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Service contractors now come from Account Management. A contract file points at the account and also
     * keeps a copy of the contractor's name and ID number, so it still reads correctly if the account changes.
     *
     * The old service_contractors table and documents.service_contractor_id column are left untouched.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->unsignedBigInteger('contractor_user_id')->nullable()->index()->after('contractor_name');
            $table->string('contractor_id_number', 50)->nullable()->after('contractor_user_id');
        });

        if (! Schema::hasTable('service_contractors')) {
            return;
        }

        DB::table('documents')->whereNotNull('service_contractor_id')->orderBy('id')->each(function ($document) {
            $contractor = DB::table('service_contractors')->where('id', $document->service_contractor_id)->first();
            if (! $contractor) {
                return;
            }

            $user = DB::table('users')->where('id_number', $contractor->id_number)->first();

            DB::table('documents')->where('id', $document->id)->update([
                'contractor_id_number' => $contractor->id_number,
                'contractor_user_id' => $user?->id,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropIndex(['contractor_user_id']);
            $table->dropColumn(['contractor_user_id', 'contractor_id_number']);
        });
    }
};
