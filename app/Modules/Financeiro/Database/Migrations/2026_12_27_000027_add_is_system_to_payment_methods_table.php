<?php

use App\Modules\Financeiro\Models\PaymentMethod;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table): void {
            $table->boolean('is_system')->default(false)->after('position');
        });

        $now = now();

        foreach (DB::table('companies')->pluck('id') as $companyId) {
            foreach (PaymentMethod::SYSTEM_DEFAULTS as $default) {
                $existing = DB::table('payment_methods')
                    ->where('company_id', $companyId)
                    ->where('name', $default['name'])
                    ->first();

                if ($existing) {
                    DB::table('payment_methods')
                        ->where('id', $existing->id)
                        ->update([
                            'is_system' => true,
                            'deleted_at' => null,
                            'updated_at' => $now,
                        ]);

                    continue;
                }

                DB::table('payment_methods')->insert([
                    'id' => (string) Str::uuid7(),
                    'company_id' => $companyId,
                    'name' => $default['name'],
                    'type' => $default['type'],
                    'is_active' => true,
                    'is_system' => true,
                    'position' => $default['position'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table): void {
            $table->dropColumn('is_system');
        });
    }
};
