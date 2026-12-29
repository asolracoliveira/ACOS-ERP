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
        Schema::create('banks', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 4)->nullable();
            $table->string('ispb', 8)->nullable();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->string('logo')->nullable();
            $table->string('institution', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('code', 'banks_code_idx');
            $table->index('ispb', 'banks_ispb_idx');
            $table->index(['is_active', 'name'], 'banks_active_name_idx');
        });

        $this->seedDefaultCatalog();
    }

    public function down(): void
    {
        Schema::dropIfExists('banks');
    }

    protected function seedDefaultCatalog(): void
    {
        /** @var list<array{code: ?string, ispb: ?string, name: string, legal_name: ?string, logo: ?string, institution: ?string}> $rows */
        $rows = require __DIR__.'/../Data/banks.php';
        $now = now();
        $records = [];

        foreach ($rows as $row) {
            $records[] = [
                'id' => (string) Str::uuid(),
                'code' => $row['code'],
                'ispb' => $row['ispb'],
                'name' => $row['name'],
                'legal_name' => $row['legal_name'],
                'logo' => $row['logo'],
                'institution' => $row['institution'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($records, 100) as $chunk) {
            DB::table('banks')->insert($chunk);
        }
    }
};
