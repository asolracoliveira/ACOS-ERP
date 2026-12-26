<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'company_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * Best effort rollback: restores a nullable company_id populated from the
     * user's first company membership. The original single-company link is
     * not recoverable when a user belongs to several companies.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('users', 'company_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignUuid('company_id')
                    ->nullable()
                    ->constrained('companies')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('company_user')) {
            return;
        }

        $memberships = DB::table('company_user')
            ->orderBy('created_at')
            ->get()
            ->groupBy('user_id');

        foreach (DB::table('users')->pluck('id') as $userId) {
            $membership = $memberships->get($userId)?->first();

            if ($membership !== null) {
                DB::table('users')
                    ->where('id', $userId)
                    ->update(['company_id' => $membership->company_id]);
            }
        }
    }
};
