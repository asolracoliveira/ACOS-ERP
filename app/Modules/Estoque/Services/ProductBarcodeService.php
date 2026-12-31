<?php

namespace App\Modules\Estoque\Services;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Models\Product;
use Illuminate\Validation\ValidationException;

class ProductBarcodeService
{
    /**
     * Gera o próximo código de barras EAN-8 interno da empresa no padrão 29XXXXX + dígito verificador.
     *
     * @throws ValidationException
     */
    public function generateEan8(Company|string $company): string
    {
        $companyId = $company instanceof Company ? $company->getKey() : $company;

        $max = 0;

        $barcodes = Product::withTrashed()
            ->where('company_id', $companyId)
            ->whereNotNull('barcode')
            ->where('barcode', '!=', '')
            ->pluck('barcode');

        foreach ($barcodes as $barcode) {
            if (is_string($barcode) && preg_match('/^29(\d{5})\d$/', $barcode, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        $next = $max + 1;

        if ($next > 99999) {
            throw ValidationException::withMessages([
                'barcode' => 'Não há mais códigos de barras EAN-8 internos disponíveis para esta empresa.',
            ]);
        }

        $base = sprintf('29%05d', $next);

        return $base.$this->ean8CheckDigit($base);
    }

    public function ean8CheckDigit(string $base): int
    {
        $sum = 0;

        for ($position = 0; $position < 7; $position++) {
            $digit = (int) $base[$position];
            $sum += $digit * ($position % 2 === 0 ? 3 : 1);
        }

        return (10 - ($sum % 10)) % 10;
    }
}
