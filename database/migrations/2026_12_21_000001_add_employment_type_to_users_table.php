<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * permanent            = Permanent Employee   (listed as Accountable in Inventory)
     * contract_of_service  = Contract of Service  (listed as Co-Accountable in Inventory)
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employment_type', 30)->nullable()->after('role')->index();
        });

        // Inventory used to keep its own list of names ("Manage people"). Where one of those names clearly belongs
        // to exactly one account (same first and last name), label that account the same way so nothing starts empty.
        // Accounts that cannot be matched are simply left "not set" and can be labeled in Account Management.
        if (! Schema::hasTable('inventory_people')) {
            return;
        }

        // Names are compared as plain lowercase letters, so "Zharen May B. Narca" matches the account
        // "Zharen May" + "Narca", and "Perry G.I. Del Rosario" matches "Perry" + "Del Rosario".
        $plain = fn (?string $value) => preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower((string) $value));

        $users = DB::table('users')->whereNull('deleted_at')->get(['id', 'first_name', 'last_name']);

        foreach (DB::table('inventory_people')->get() as $person) {
            $name = $plain($person->name);

            $matches = $users->filter(function ($user) use ($plain, $name) {
                $first = $plain($user->first_name);
                $last = $plain($user->last_name);

                return $first !== '' && $last !== ''
                    && mb_strlen($name) >= mb_strlen($first) + mb_strlen($last)
                    && str_starts_with($name, $first)
                    && str_ends_with($name, $last);
            });

            if ($matches->count() === 1) {
                DB::table('users')
                    ->where('id', $matches->first()->id)
                    ->whereNull('employment_type')
                    ->update(['employment_type' => $person->type === 'co_accountable' ? 'contract_of_service' : 'permanent']);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('employment_type');
        });
    }
};
