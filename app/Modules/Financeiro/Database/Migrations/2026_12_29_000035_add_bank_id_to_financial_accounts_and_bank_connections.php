<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_accounts', function (Blueprint $table): void {
            $table->uuid('bank_id')->nullable()->after('type');
            $table->index('bank_id');
        });

        Schema::table('bank_connections', function (Blueprint $table): void {
            $table->uuid('bank_id')->nullable()->after('financial_account_id');
            $table->index('bank_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('financial_accounts', function (Blueprint $table): void {
                $table->foreign('bank_id')->references('id')->on('banks')->nullOnDelete();
            });

            Schema::table('bank_connections', function (Blueprint $table): void {
                $table->foreign('bank_id')->references('id')->on('banks')->nullOnDelete();
            });
        }

        $this->backfill();
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('bank_connections', function (Blueprint $table): void {
                $table->dropForeign(['bank_id']);
            });

            Schema::table('financial_accounts', function (Blueprint $table): void {
                $table->dropForeign(['bank_id']);
            });
        }

        Schema::table('bank_connections', function (Blueprint $table): void {
            $table->dropIndex(['bank_id']);
            $table->dropColumn('bank_id');
        });

        Schema::table('financial_accounts', function (Blueprint $table): void {
            $table->dropIndex(['bank_id']);
            $table->dropColumn('bank_id');
        });
    }

    protected function backfill(): void
    {
        $banks = DB::table('banks')->whereNull('deleted_at')->get(['id', 'name', 'legal_name', 'institution']);

        if ($banks->isEmpty()) {
            return;
        }

        $byInstitution = [];

        foreach ($banks as $bank) {
            if (filled($bank->institution)) {
                $byInstitution[$bank->institution] = $bank->id;
            }
        }

        foreach (DB::table('bank_connections')->whereNull('bank_id')->whereNotNull('institution')->get(['id', 'institution']) as $connection) {
            if (isset($byInstitution[$connection->institution])) {
                DB::table('bank_connections')->where('id', $connection->id)->update(['bank_id' => $byInstitution[$connection->institution]]);
            }
        }

        $normalize = static function (?string $value): string {
            $value = Str::ascii(mb_strtolower(trim((string) $value)));
            $value = preg_replace('/\bbanco\b/i', ' ', $value) ?? $value;
            $value = preg_replace('/\b(s\.?a\.?|s\/a)\b/i', ' ', $value) ?? $value;
            $value = preg_replace('/[^a-z0-9]+/', ' ', $value) ?? $value;

            return trim($value);
        };

        $nameIndex = [];

        foreach ($banks as $bank) {
            foreach ([$bank->name, $bank->legal_name] as $candidate) {
                $key = $normalize($candidate);

                if ($key !== '' && ! isset($nameIndex[$key])) {
                    $nameIndex[$key] = $bank->id;
                }
            }
        }

        foreach (DB::table('financial_accounts')->whereNull('bank_id')->whereNotNull('bank_name')->get(['id', 'bank_name']) as $account) {
            $key = $normalize($account->bank_name);

            if ($key !== '' && isset($nameIndex[$key])) {
                DB::table('financial_accounts')->where('id', $account->id)->update(['bank_id' => $nameIndex[$key]]);
            }
        }
    }
};
