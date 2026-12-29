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
        Schema::create('acquirers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['is_active', 'name'], 'acquirers_active_name_idx');
        });

        $this->seedDefaultCatalog();
    }

    public function down(): void
    {
        Schema::dropIfExists('acquirers');
    }

    protected function seedDefaultCatalog(): void
    {
        /** @var list<array{name: string, logo: ?string}> $rows */
        $rows = require __DIR__.'/../Data/acquirers.php';
        $now = now();
        $records = [];

        foreach ($rows as $row) {
            $records[] = [
                'id' => (string) Str::uuid(),
                'name' => $row['name'],
                'logo' => $row['logo'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($records, 100) as $chunk) {
            DB::table('acquirers')->insert($chunk);
        }
    }
};
