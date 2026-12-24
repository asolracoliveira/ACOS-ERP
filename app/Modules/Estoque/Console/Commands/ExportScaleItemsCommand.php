<?php

namespace App\Modules\Estoque\Console\Commands;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Services\Balanca\TxtItensExporter;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

class ExportScaleItemsCommand extends Command
{
    protected $signature = 'estoque:balanca:exportar
        {--company= : UUID da empresa. Se omitido, exporta todas as empresas ativas.}
        {--path= : Diretório base de saída (padrão: storage/app/balanca).}';

    protected $description = 'Gera o arquivo TXTITENS.TXT para carga de produtos na balança Toledo.';

    public function handle(TxtItensExporter $exporter, Filesystem $files): int
    {
        $companies = Company::query()
            ->where('is_active', true)
            ->when(
                $this->option('company'),
                fn ($query, string $companyId) => $query->whereKey($companyId),
            )
            ->orderBy('trade_name')
            ->get();

        if ($companies->isEmpty()) {
            $this->error('Nenhuma empresa ativa encontrada para exportar.');

            return self::FAILURE;
        }

        $basePath = $this->option('path')
            ?: storage_path('app/'.trim((string) config('estoque.balanca.directory', 'balanca'), '/'));

        $filename = (string) config('estoque.balanca.filename', 'TXTITENS.TXT');

        foreach ($companies as $company) {
            $result = $exporter->build($company);
            $directory = $basePath.DIRECTORY_SEPARATOR.$company->getKey();

            $files->ensureDirectoryExists($directory);
            $files->replace($directory.DIRECTORY_SEPARATOR.$filename, $result['content']);

            $this->info(sprintf(
                '%s: %d item(ns) exportado(s) para %s',
                $company->name,
                $result['exported'],
                $directory.DIRECTORY_SEPARATOR.$filename,
            ));

            foreach ($result['skipped'] as $sku) {
                $this->warn("  SKU ignorado (sem código numérico): {$sku}");
            }
        }

        return self::SUCCESS;
    }
}
