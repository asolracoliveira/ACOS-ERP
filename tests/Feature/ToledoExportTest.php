<?php

namespace Tests\Feature;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Services\Balanca\TxtItensExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

class ToledoExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_fixed_width_lines_for_weighed_and_unit_products(): void
    {
        $company = Company::factory()->create();

        $company->products()->create([
            'sku' => '123',
            'name' => 'Queijo Minas',
            'unit' => 'kg',
            'price_cents' => 45.90,
        ]);

        $company->products()->create([
            'sku' => '98765',
            'name' => 'Refrigerante 2L',
            'unit' => 'un',
            'price_cents' => 8.99,
        ]);

        $result = app(TxtItensExporter::class)->build($company);

        $this->assertSame(2, $result['exported']);
        $this->assertSame([], $result['skipped']);

        $lines = explode("\r\n", rtrim($result['content'], "\r\n"));

        $this->assertCount(2, $lines);
        $this->assertSame(TxtItensExporter::LINE_LENGTH, strlen($lines[0]));
        $this->assertSame(TxtItensExporter::LINE_LENGTH, strlen($lines[1]));

        // DD(00) EE(00) T(0=peso) CCCCCC(200123) PPPPPP(004590)
        $this->assertStringStartsWith('00000200123004590', $lines[0]);
        // DD(00) EE(00) T(1=unidade) CCCCCC(098765) PPPPPP(000899)
        $this->assertStringStartsWith('00001098765000899', $lines[1]);

        $this->assertStringStartsWith('QUEIJO MINAS', substr($lines[0], 20, 25));
        $this->assertStringStartsWith('REFRIGERANTE 2L', substr($lines[1], 20, 25));
    }

    public function test_it_skips_products_without_numeric_code(): void
    {
        $company = Company::factory()->create();

        DB::table('products')->insert([
            [
                'id' => (string) Str::uuid(),
                'company_id' => $company->id,
                'sku' => 'SKU-A',
                'name' => 'Produto A',
                'unit' => 'kg',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'company_id' => $company->id,
                'sku' => 'KS-42',
                'name' => 'Produto B',
                'unit' => 'un',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $result = app(TxtItensExporter::class)->build($company);

        $this->assertSame(1, $result['exported']);
        $this->assertSame(['SKU-A'], $result['skipped']);
    }

    public function test_export_command_writes_txtitens_file_per_company(): void
    {
        $company = Company::factory()->create();

        $company->products()->create([
            'sku' => '123',
            'name' => 'Queijo Minas',
            'unit' => 'kg',
            'price_cents' => 45.90,
        ]);

        $directory = storage_path('framework/testing/balanca-'.Str::uuid());

        $this->artisan('estoque:balanca:exportar', [
            '--company' => $company->id,
            '--path' => $directory,
        ])->assertSuccessful();

        $path = $directory.DIRECTORY_SEPARATOR.$company->id.DIRECTORY_SEPARATOR.'TXTITENS.TXT';

        $this->assertFileExists($path);
        $this->assertSame(TxtItensExporter::LINE_LENGTH, strlen(rtrim(file_get_contents($path), "\r\n")));

        File::deleteDirectory($directory);
    }
}
