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
        Schema::create('card_brands', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code', 10)->nullable();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index('code', 'card_brands_code_idx');
            $table->index(['is_active', 'name'], 'card_brands_active_name_idx');
        });

        $now = now();
        $seeds = [
            ['code' => '001', 'name' => 'American Express'],
            ['code' => '002', 'name' => 'Visa'],
            ['code' => '003', 'name' => 'Mastercard'],
            ['code' => '004', 'name' => 'Elo'],
        ];

        foreach ($seeds as $seed) {
            DB::table('card_brands')->insert([
                'id' => (string) Str::uuid(),
                'code' => $seed['code'],
                'name' => $seed['name'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::create('acquirer_card_brand', function (Blueprint $table): void {
            $table->foreignUuid('acquirer_id')->constrained('acquirers')->cascadeOnDelete();
            $table->foreignUuid('card_brand_id')->constrained('card_brands')->cascadeOnDelete();
            $table->timestampsTz();

            $table->primary(['acquirer_id', 'card_brand_id']);
        });

        $this->migrateLegacyJsonBrands();
    }

    public function down(): void
    {
        Schema::dropIfExists('acquirer_card_brand');
        Schema::dropIfExists('card_brands');
    }

    protected function migrateLegacyJsonBrands(): void
    {
        $brands = DB::table('card_brands')->get(['id', 'code', 'name']);

        $findByName = static function (string $name) use ($brands): ?object {
            $needle = Str::lower(trim($name));

            return $brands->first(fn (object $brand): bool => Str::lower(trim((string) $brand->name)) === $needle);
        };

        foreach (DB::table('acquirers')->whereNotNull('brands')->get(['id', 'brands']) as $acquirer) {
            $rows = json_decode((string) $acquirer->brands, true);

            if (! is_array($rows)) {
                continue;
            }

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $description = trim((string) ($row['description'] ?? $row['name'] ?? ''));
                $code = trim((string) ($row['code'] ?? ''));

                if ($description === '') {
                    continue;
                }

                $brand = $findByName($description);

                if ($brand === null) {
                    $id = (string) Str::uuid();
                    $now = now();

                    DB::table('card_brands')->insert([
                        'id' => $id,
                        'code' => $code !== '' ? $code : null,
                        'name' => $description,
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    $brand = (object) ['id' => $id, 'code' => $code, 'name' => $description];
                    $brands->push($brand);
                }

                DB::table('acquirer_card_brand')->insertOrIgnore([
                    'acquirer_id' => $acquirer->id,
                    'card_brand_id' => $brand->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }
};
