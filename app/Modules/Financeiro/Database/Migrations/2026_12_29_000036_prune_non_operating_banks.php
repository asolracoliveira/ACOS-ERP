<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * ISPB das instituições removidas do catálogo por não operarem mais no Brasil
     * (liquidação extrajudicial, instituições sem autorização ativa/não bancárias e HSBC).
     *
     * @var list<string>
     */
    protected array $removedIspb = [
        // Em liquidação extrajudicial (BCB — Regimes de resolução)
        '09526594', // Banco Master de Investimento
        '33923798', // Banco Master S/A
        '11581339', // BMP SCMEPP
        '23862762', // Will Financeira
        '05491616', // Cooperativa de Crédito, Poupança e Serviços Financeiros
        '00329598', // Sefer Investimentos
        '67030395', // Trustee DTVM
        '39416705', // Octa SCD
        '33886862', // Master S/A Corretora
        '34829992', // CBSF DTVM
        '34337707', // BMP SCD
        '12473687', // Conta Pronta IP
        '02671743', // Banvox DTVM
        '58497702', // Banco LetsBank
        '61024352', // Banco Pleno
        '08482873', // Cooperagre
        '16814330', // BK IP
        '53822116', // MW IP
        '33884941', // Banco Master Múltiplo
        // Sem autorização ativa / não são bancos
        '00394460', // Secretaria do Tesouro Nacional - STN
        '00954288', // Fundo Garantidor de Créditos - FGC
        '48756121', // A55 SCD (fora da Relação de Instituições em Funcionamento do BCB)
        // Não opera mais no Brasil (venda das operações de varejo ao Bradesco em 2016)
        '53518684', // Banco HSBC S.A.
    ];

    public function up(): void
    {
        $bankIds = DB::table('banks')->whereIn('ispb', $this->removedIspb)->pluck('id')->all();

        if ($bankIds === []) {
            return;
        }

        DB::table('financial_accounts')->whereIn('bank_id', $bankIds)->update(['bank_id' => null]);
        DB::table('bank_connections')->whereIn('bank_id', $bankIds)->update(['bank_id' => null]);
        DB::table('banks')->whereIn('id', $bankIds)->delete();
    }

    public function down(): void
    {
        // Limpeza proposital do catálogo; não recria os bancos removidos.
    }
};
