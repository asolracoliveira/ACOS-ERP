<?php

namespace App\Modules\Estoque\Services\Balanca;

use App\Modules\Core\Models\Company;
use App\Modules\Estoque\Models\Product;
use Illuminate\Support\Str;

/**
 * Gera o conteúdo do arquivo TXTITENS.TXT no layout fixo da Toledo.
 *
 * Layout (320 bytes por linha, ASCII, CRLF):
 * DD(2) EE(2) T(1) CCCCCC(6) PPPPPP(6) VVV(3) D1(25) D2(25) R1..R5(50 cada).
 *
 * T segue a tabela oficial Toledo: 0 = venda por peso, 1 = venda por unidade.
 * O prefixo 2 no código do item é uma convenção do cliente para pesáveis
 * (ver DECISIONS.md, ADR-0013), não uma exigência do layout.
 */
class TxtItensExporter
{
    public const LINE_LENGTH = 320;

    public const TYPE_WEIGHED = '0';

    public const TYPE_UNIT = '1';

    /**
     * Build the TXTITENS.TXT content for a company.
     *
     * @return array{content: string, exported: int, skipped: list<string>}
     */
    public function build(Company $company): array
    {
        $products = Product::query()
            ->where('company_id', $company->getKey())
            ->where('is_active', true)
            ->orderBy('sku')
            ->get();

        $lines = [];
        $skipped = [];

        foreach ($products as $product) {
            $line = $this->buildLine($product);

            if ($line === null) {
                $skipped[] = (string) $product->sku;

                continue;
            }

            $lines[] = $line;
        }

        return [
            'content' => $lines === [] ? '' : implode("\r\n", $lines)."\r\n",
            'exported' => count($lines),
            'skipped' => $skipped,
        ];
    }

    /**
     * Build a single fixed-width line. Returns null when the product has no
     * numeric code that can be mapped to the six-digit Toledo code.
     */
    public function buildLine(Product $product): ?string
    {
        $weighed = $this->isWeighed($product);
        $type = $weighed ? self::TYPE_WEIGHED : self::TYPE_UNIT;

        $code = $this->itemCode($product, $type);

        if ($code === null) {
            return null;
        }

        $name = $this->description((string) $product->name);
        $validityDays = (int) config('estoque.balanca.validity_days', 0);

        // O cast de dinheiro do Product expõe o preço em reais; o layout Toledo
        // espera o valor inteiro em centavos.
        $priceCents = (int) round(((float) $product->price_cents) * 100);

        $line = $this->numericField((int) config('estoque.balanca.department', 0), 2)
            .$this->numericField((int) config('estoque.balanca.label', 0), 2)
            .$type
            .$code
            .$this->numericField($priceCents, 6)
            .$this->numericField($validityDays, 3)
            .$this->fixed($name, 25)
            .$this->fixed(substr($name, 25), 25)
            .str_repeat(' ', 250);

        return $line;
    }

    private function isWeighed(Product $product): bool
    {
        $weighedUnits = array_map(
            static fn (mixed $unit): string => Str::lower((string) $unit),
            (array) config('estoque.balanca.weighed_units', ['kg']),
        );

        return in_array(Str::lower((string) $product->unit), $weighedUnits, true);
    }

    /**
     * Six-digit item code. Weighed products use the client convention of a
     * leading 2 followed by five digits; unit products keep the last six
     * digits of the SKU (barcode fallback), zero-padded on the left.
     */
    private function itemCode(Product $product, string $type): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $product->sku);

        if ($digits === '' || $digits === null) {
            $digits = preg_replace('/\D+/', '', (string) $product->barcode);
        }

        if ($digits === '' || $digits === null) {
            return null;
        }

        if ($type === self::TYPE_WEIGHED) {
            return '2'.str_pad(substr($digits, -5), 5, '0', STR_PAD_LEFT);
        }

        return str_pad(substr($digits, -6), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Normalize to printable ASCII so every character occupies one byte.
     */
    private function description(string $value): string
    {
        return Str::upper(
            (string) preg_replace('/[^\x20-\x7E]/', '', Str::ascii($value)),
        );
    }

    private function fixed(string $value, int $length): string
    {
        return str_pad(substr($value, 0, $length), $length, ' ');
    }

    private function numericField(int $value, int $length): string
    {
        $max = (10 ** $length) - 1;

        return str_pad((string) max(0, min($value, $max)), $length, '0', STR_PAD_LEFT);
    }
}
