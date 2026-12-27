<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['customers', 'suppliers', 'sellers', 'carriers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->string('code', 30)->nullable()->after('id');
                $table->string('rg', 30)->nullable()->after('document');
                $table->date('birth_date')->nullable()->after('rg');
                $table->string('gender', 30)->nullable()->after('birth_date');
                $table->date('opened_at')->nullable()->after('gender');
                $table->string('state_registration', 30)->nullable()->after('opened_at');
                $table->string('municipal_registration', 30)->nullable()->after('state_registration');
                $table->string('taxpayer', 10)->default('nao')->after('municipal_registration');
                $table->string('mobile', 30)->nullable()->after('phone');
                $table->string('whatsapp', 30)->nullable()->after('mobile');
                $table->unique(['company_id', 'code']);

                if ($tableName === 'suppliers') {
                    $table->string('supply_type', 20)->default('produto')->after('taxpayer');
                }

                if ($tableName === 'sellers') {
                    $table->decimal('commission_percent', 5, 2)->default(0)->after('taxpayer');
                    $table->string('coupon', 30)->nullable()->after('commission_percent');
                }
            });
        }

        Schema::table('employees', function (Blueprint $table): void {
            $table->string('code', 30)->nullable()->after('id');
            $table->string('rg', 30)->nullable()->after('document');
            $table->date('birth_date')->nullable()->after('rg');
            $table->string('gender', 30)->nullable()->after('birth_date');
            $table->unsignedBigInteger('salary_cents')->nullable()->after('hired_at');
            $table->string('mobile', 30)->nullable()->after('phone');
            $table->string('whatsapp', 30)->nullable()->after('mobile');
            $table->unique(['company_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropUnique(['company_id', 'code']);
            $table->dropColumn(['code', 'rg', 'birth_date', 'gender', 'salary_cents', 'mobile', 'whatsapp']);
        });

        foreach (['customers', 'suppliers', 'sellers', 'carriers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropUnique(['company_id', 'code']);
                $columns = [
                    'code',
                    'rg',
                    'birth_date',
                    'gender',
                    'opened_at',
                    'state_registration',
                    'municipal_registration',
                    'taxpayer',
                    'mobile',
                    'whatsapp',
                ];

                if ($tableName === 'suppliers') {
                    $columns[] = 'supply_type';
                }

                if ($tableName === 'sellers') {
                    $columns[] = 'commission_percent';
                    $columns[] = 'coupon';
                }

                $table->dropColumn($columns);
            });
        }
    }
};
