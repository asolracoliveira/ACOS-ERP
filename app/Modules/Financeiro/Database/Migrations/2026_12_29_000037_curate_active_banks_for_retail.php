<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Instituições mantidas ativas para o público-alvo do ACOS-ERP (comércio varejista):
     * bancos comerciais/múltiplos e Caixa, cooperativas de crédito, instituições de pagamento/fintechs
     * de varejo e as financeiras Cora e SumUp. O restante do catálogo permanece cadastrado,
     * porém inativo (pode ser reativado em Financeiro › Bancos quando necessário).
     *
     * @var list<string>
     */
    protected array $activeIspb = [
        // Bancos comerciais, múltiplos e Caixa
        '00000000', // Banco do Brasil
        '04902979', // Banco da Amazônia
        '07237373', // Banco do Nordeste
        '28127603', // Banestes
        '90400888', // Santander
        '04913711', // Banpará
        '92702067', // Banrisul
        '13009717', // Banese
        '00000208', // BRB
        '00416968', // Inter
        '00360305', // Caixa
        '10664513', // Agibank
        '30306294', // BTG Pactual
        '92894922', // Banco Original
        '71027866', // BS2
        '60746948', // Bradesco
        '28195667', // ABC Brasil
        '14388334', // Paraná Banco
        '27098060', // Digio
        '31872495', // C6 Bank
        '60701190', // Itaú
        '33264668', // Banco XP
        '17184037', // Mercantil
        '58160789', // Safra
        '17351180', // Tribanco
        '60889128', // Sofisa
        '62144175', // Pine
        '62232889', // Daycoval
        '59285411', // Banco Pan
        '01858774', // BV
        // Cooperativas de crédito (Sicoob, Sicredi, Cresol, Unicred e demais centrais/singulares)
        '01181521', // Sicredi
        '02038232', // Sicoob
        '10398952', // Cresol
        '00315557', // Unicred
        '05463212', // Ailos
        '04632856', // CREDISIS - CENTRAL DE COOPERATIVAS DE CRÉDITO
        '03046391', // UNIPRIME CENTRAL NACIONAL - CENTRAL NACIONAL DE COOPERATIVA DE CREDITO
        '81723108', // CREDICOAMO CREDITO RURAL COOPERATIVA
        '04715685', // COOPERATIVA DE CRÉDITO MÚTUO DOS DESPACHANTES DE TRÂNSITO DE SANTA CATARINA E RIO GRANDE DO SUL - SICOOB CREDITRAN
        '02398976', // Sisprime
        '62109566', // CREDISAN COOPERATIVA DE CRÉDITO
        '03973814', // SERVICOOP - COOPERATIVA DE CRÉDITO DOS SERVIDORES PÚBLICOS ESTADUAIS E MUNICIPAIS DO RIO GRANDE DO SUL
        '08253539', // COOPERATIVA DE CREDITO SULCREDI AMPLEA
        '76461557', // Cooperativa de Crédito Rural Coopavel
        '01073966', // Cooperativa de Crédito Rural de Abelardo Luz - Sulcredi/Crediluz
        '01330387', // COOPERATIVA DE CRÉDITO POPULAR DO BRASIL - CREHNOR
        '01658426', // COOPERFORTE COOPERATIVA DE CRÉDITO E INVESTIMENTOS LTDA
        '03844699', // COOPERATIVA DE ECONOMIA E CREDITO MUTUO DOS TRABALHADORES PORTUARIOS DA GRANDE VITORIA - CREDESTIVA.
        '08240446', // COOPERATIVA DE CREDITO RURAL DE IBIAM - SULCREDI/IBIAM
        '39343350', // LAR COOPERATIVA DE CRÉDITO - LAR CREDI
        '27302181', // COOPERATIVA DE CRÉDITO DOS SERVIDORES DA UNIVERSIDADE FEDERAL DO ESPIRITO SANTO
        '00204963', // COOPERATIVA DE CREDITO RURAL SEARA - CREDISEARA
        '82096447', // CREDI&GENTE - COOPERATIVA DE CRÉDITO E INVESTIMENTOS
        '92825397', // COOPERATIVA DE ECONOMIA E CRÉDITO MÚTUO DOS ELETRICITÁRIOS E DOS TRABALHADORES DAS EMPRESAS DO SETOR DE ENERGIA - COOPCRECE
        '04306351', // INDEPENDÊNCIA COOPERATIVA DE CRÉDITO E INVESTIMENTO - INDEPENDÊNCIA COOPERATIVA DE CRÉDITO
        // Instituições de pagamento e fintechs de varejo
        '18236120', // Nubank
        '08561701', // PagBank
        '16501555', // Stone
        '10573521', // Mercado Pago
        '18189547', // InfinitePay
        '22896431', // PicPay
        '09089356', // Efí
        '19540550', // Asaas
        '01027058', // Cielo
        '10440482', // Getnet
        '15111975', // iugu
        '20855875', // Neon
        '20018183', // Stark Bank
        '19468242', // iFood Pago
        '54811417', // Woovi
        // Financeiras/SCFI relevantes (Cora e SumUp)
        '37880206', // Cora
        '37241230', // SumUp
    ];

    public function up(): void
    {
        $now = now();

        // Desativa somente registros do catálogo padrão (ISPB ou o registro manual Ton).
        DB::table('banks')->whereNotNull('ispb')->update(['is_active' => false, 'updated_at' => $now]);
        DB::table('banks')->whereNull('ispb')->where('institution', 'ton')->update(['is_active' => false, 'updated_at' => $now]);

        DB::table('banks')->whereIn('ispb', $this->activeIspb)->update(['is_active' => true, 'updated_at' => $now]);
        DB::table('banks')->whereNull('ispb')->where('institution', 'ton')->update(['is_active' => true, 'updated_at' => $now]);
    }

    public function down(): void
    {
        $now = now();

        DB::table('banks')->whereNotNull('ispb')->update(['is_active' => true, 'updated_at' => $now]);
        DB::table('banks')->whereNull('ispb')->where('institution', 'ton')->update(['is_active' => true, 'updated_at' => $now]);
    }
};
