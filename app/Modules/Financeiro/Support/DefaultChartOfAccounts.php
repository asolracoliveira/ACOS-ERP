<?php

namespace App\Modules\Financeiro\Support;

use App\Modules\Financeiro\Enums\AccountType;

final class DefaultChartOfAccounts
{
    /**
     * @return list<array{code: string, name: string, type: AccountType, allows_posting: bool, parent_code: ?string}>
     */
    public static function all(): array
    {
        $rows = [];
        self::flatten(self::tree(), null, null, $rows);

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $nodes
     * @param  list<array{code: string, name: string, type: AccountType, allows_posting: bool, parent_code: ?string}>  $rows
     */
    private static function flatten(array $nodes, ?AccountType $inheritedType, ?string $parentCode, array &$rows): void
    {
        foreach ($nodes as $rawCode => $definition) {
            $code = (string) $rawCode;
            $node = is_string($definition) ? ['name' => $definition] : $definition;
            $type = $node['type'] ?? $inheritedType;
            $children = $node['children'] ?? [];

            $rows[] = [
                'code' => $code,
                'name' => (string) $node['name'],
                'type' => $type,
                'allows_posting' => $children === [],
                'parent_code' => $parentCode,
            ];

            if ($children !== []) {
                self::flatten($children, $type, $code, $rows);
            }
        }
    }

    /**
     * Árvore padrão do plano de contas (Modelo B): plano completo cadastrado;
     * a operação de contas a pagar/receber usa somente contas de resultado (4/5/6).
     *
     * @return array<string, mixed>
     */
    private static function tree(): array
    {
        return [
            '1' => ['name' => 'Ativo', 'type' => AccountType::Asset, 'children' => [
                '1.01' => ['name' => 'Ativo Circulante', 'children' => [
                    '1.01.01' => ['name' => 'Caixa e Equivalentes de Caixa', 'children' => [
                        '1.01.01.001' => 'Caixa',
                        '1.01.01.002' => 'Bancos – conta movimento',
                        '1.01.01.003' => 'Conta pagamento / carteira digital',
                        '1.01.01.004' => 'Aplicações financeiras – liquidez imediata',
                    ]],
                    '1.01.02' => ['name' => 'Contas a Receber', 'children' => [
                        '1.01.02.001' => 'Clientes – serviços',
                        '1.01.02.002' => 'Clientes – produtos e software',
                        '1.01.02.003' => 'Cartões e adquirentes a receber',
                        '1.01.02.004' => 'Outros recebíveis',
                        '1.01.02.005' => '(-) PCLD – perdas estimadas com créditos duvidosos',
                    ]],
                    '1.01.03' => ['name' => 'Estoques', 'children' => [
                        '1.01.03.001' => 'Produtos para revenda',
                        '1.01.03.002' => 'Peças e componentes',
                        '1.01.03.003' => 'Insumos e consumíveis técnicos',
                        '1.01.03.004' => 'Estoques em trânsito',
                        '1.01.03.005' => '(-) Ajustes e perdas de estoque',
                    ]],
                    '1.01.04' => ['name' => 'Tributos a Recuperar', 'children' => [
                        '1.01.04.001' => 'ICMS a recuperar',
                        '1.01.04.002' => 'PIS/COFINS a recuperar',
                        '1.01.04.003' => 'ISS a recuperar',
                        '1.01.04.004' => 'IBS a recuperar',
                        '1.01.04.005' => 'CBS a recuperar',
                        '1.01.04.006' => 'IRRF a compensar',
                    ]],
                    '1.01.05' => ['name' => 'Adiantamentos e Outros Créditos', 'children' => [
                        '1.01.05.001' => 'Adiantamentos a fornecedores',
                        '1.01.05.002' => 'Adiantamentos a funcionários',
                        '1.01.05.003' => 'Depósitos e cauções',
                        '1.01.05.004' => 'Outros créditos operacionais',
                    ]],
                ]],
                '1.02' => ['name' => 'Ativo Não Circulante', 'children' => [
                    '1.02.01' => ['name' => 'Realizável a Longo Prazo', 'children' => [
                        '1.02.01.001' => 'Empréstimos a partes relacionadas',
                        '1.02.01.002' => 'Depósitos judiciais',
                        '1.02.01.003' => 'Créditos tributários de longo prazo',
                    ]],
                    '1.02.02' => ['name' => 'Imobilizado', 'children' => [
                        '1.02.02.001' => 'Computadores e servidores',
                        '1.02.02.002' => 'Equipamentos de teste e ferramentas',
                        '1.02.02.003' => 'Móveis e utensílios',
                        '1.02.02.004' => 'Veículos',
                        '1.02.02.005' => 'Benfeitorias em imóveis de terceiros',
                        '1.02.02.006' => '(-) Depreciação acumulada',
                    ]],
                    '1.02.03' => ['name' => 'Intangível', 'children' => [
                        '1.02.03.001' => 'Softwares e licenças adquiridas',
                        '1.02.03.002' => 'Software ACOS – desenvolvimento capitalizado',
                        '1.02.03.003' => 'Marca e domínios',
                        '1.02.03.004' => '(-) Amortização acumulada',
                    ]],
                ]],
            ]],

            '2' => ['name' => 'Passivo', 'type' => AccountType::Liability, 'children' => [
                '2.01' => ['name' => 'Passivo Circulante', 'children' => [
                    '2.01.01' => ['name' => 'Fornecedores', 'children' => [
                        '2.01.01.001' => 'Fornecedores nacionais',
                        '2.01.01.002' => 'Fornecedores estrangeiros',
                        '2.01.01.003' => 'Fornecedores de serviços',
                    ]],
                    '2.01.02' => ['name' => 'Obrigações Trabalhistas e Sociais', 'children' => [
                        '2.01.02.001' => 'Salários a pagar',
                        '2.01.02.002' => 'Férias e 13º a pagar',
                        '2.01.02.003' => 'INSS a recolher',
                        '2.01.02.004' => 'FGTS a recolher',
                        '2.01.02.005' => 'IRRF folha a recolher',
                        '2.01.02.006' => 'Pró-labore a pagar',
                        '2.01.02.007' => 'Benefícios a pagar',
                    ]],
                    '2.01.03' => ['name' => 'Obrigações Tributárias', 'children' => [
                        '2.01.03.001' => 'ISS a recolher',
                        '2.01.03.002' => 'ICMS a recolher',
                        '2.01.03.003' => 'PIS/COFINS a recolher',
                        '2.01.03.004' => 'IBS a recolher',
                        '2.01.03.005' => 'CBS a recolher',
                        '2.01.03.006' => 'DAS – Simples Nacional a recolher',
                        '2.01.03.007' => 'DAS – MEI (SIMEI) a recolher',
                        '2.01.03.008' => 'IRPJ/CSLL a recolher',
                        '2.01.03.009' => 'Parcelamentos tributários',
                        '2.01.03.010' => 'Tributos retidos de terceiros a recolher',
                    ]],
                    '2.01.04' => ['name' => 'Empréstimos e Financiamentos – Curto Prazo', 'children' => [
                        '2.01.04.001' => 'Empréstimos bancários – curto prazo',
                        '2.01.04.002' => 'Financiamentos – curto prazo',
                    ]],
                    '2.01.05' => ['name' => 'Outras Obrigações', 'children' => [
                        '2.01.05.001' => 'Adiantamentos de clientes / receita diferida',
                        '2.01.05.002' => 'Aluguéis a pagar',
                        '2.01.05.003' => 'Comissões a pagar',
                        '2.01.05.004' => 'Outras contas a pagar',
                    ]],
                ]],
                '2.02' => ['name' => 'Passivo Não Circulante', 'children' => [
                    '2.02.01' => ['name' => 'Empréstimos e Financiamentos – Longo Prazo', 'children' => [
                        '2.02.01.001' => 'Empréstimos bancários – longo prazo',
                        '2.02.01.002' => 'Financiamentos – longo prazo',
                    ]],
                    '2.02.02' => ['name' => 'Parcelamentos Tributários – Longo Prazo', 'children' => [
                        '2.02.02.001' => 'Parcelamentos tributários – longo prazo',
                    ]],
                    '2.02.03' => ['name' => 'Provisões', 'children' => [
                        '2.02.03.001' => 'Provisão para garantias',
                        '2.02.03.002' => 'Provisão para contingências',
                    ]],
                ]],
            ]],

            '3' => ['name' => 'Patrimônio Líquido', 'type' => AccountType::Equity, 'children' => [
                '3.01' => ['name' => 'Capital Social', 'children' => [
                    '3.01.01' => ['name' => 'Capital Social', 'children' => [
                        '3.01.01.001' => 'Capital social',
                        '3.01.01.002' => '(-) Capital a integralizar',
                    ]],
                ]],
                '3.02' => ['name' => 'Reservas e Resultados', 'children' => [
                    '3.02.01' => ['name' => 'Reservas de Capital', 'children' => [
                        '3.02.01.001' => 'Reservas de capital',
                    ]],
                    '3.02.02' => ['name' => 'Reservas de Lucros', 'children' => [
                        '3.02.02.001' => 'Reservas de lucros',
                    ]],
                    '3.02.03' => ['name' => 'Lucros ou Prejuízos Acumulados', 'children' => [
                        '3.02.03.001' => 'Lucros ou prejuízos acumulados',
                    ]],
                ]],
                '3.03' => ['name' => 'Ajustes e Distribuições', 'children' => [
                    '3.03.01' => ['name' => 'Ajustes de Avaliação Patrimonial', 'children' => [
                        '3.03.01.001' => 'Ajustes de avaliação patrimonial',
                    ]],
                    '3.03.02' => ['name' => 'Distribuições', 'children' => [
                        '3.03.02.001' => '(-) Distribuições de lucros e retiradas',
                    ]],
                ]],
            ]],

            '4' => ['name' => 'Receitas', 'type' => AccountType::Income, 'children' => [
                '4.01' => ['name' => 'Receita Operacional Bruta', 'children' => [
                    '4.01.01' => ['name' => 'Serviços Técnicos', 'children' => [
                        '4.01.01.001' => 'Manutenção preventiva e corretiva',
                        '4.01.01.002' => 'Diagnóstico e avaliação',
                        '4.01.01.003' => 'Instalação e configuração',
                        '4.01.01.004' => 'Suporte técnico avulso',
                        '4.01.01.005' => 'Recuperação de dados e serviços especializados',
                    ]],
                    '4.01.02' => ['name' => 'Contratos e Recorrência', 'children' => [
                        '4.01.02.001' => 'Contratos de manutenção',
                        '4.01.02.002' => 'Suporte gerenciado de TI (MSP)',
                        '4.01.02.003' => 'Monitoramento e backup',
                        '4.01.02.004' => 'Licenciamento/assinatura ACOS (SaaS)',
                        '4.01.02.005' => 'Locação de equipamentos',
                    ]],
                    '4.01.03' => ['name' => 'Venda de Produtos', 'children' => [
                        '4.01.03.001' => 'Peças e componentes',
                        '4.01.03.002' => 'Equipamentos novos',
                        '4.01.03.003' => 'Equipamentos usados/recondicionados',
                        '4.01.03.004' => 'Acessórios e insumos',
                    ]],
                    '4.01.04' => ['name' => 'Serviços Complementares', 'children' => [
                        '4.01.04.001' => 'Consultoria e implantação',
                        '4.01.04.002' => 'Desenvolvimento e customizações',
                        '4.01.04.003' => 'Treinamento',
                        '4.01.04.004' => 'Outsourcing/alocação de técnicos',
                    ]],
                    '4.01.05' => ['name' => 'Revenda de Software de Terceiros', 'children' => [
                        '4.01.05.001' => 'Revenda de licenças de software (perpétuas)',
                        '4.01.05.002' => 'Assinaturas/renovações recorrentes de terceiros',
                        '4.01.05.003' => 'Upgrades e complementos de licenças',
                        '4.01.05.004' => 'Ativação e configuração de licenças',
                    ]],
                ]],
                '4.02' => ['name' => 'Deduções da Receita Bruta', 'type' => AccountType::Deduction, 'children' => [
                    '4.02.01' => ['name' => 'Tributos sobre Serviços', 'children' => [
                        '4.02.01.001' => 'ISS sobre serviços',
                    ]],
                    '4.02.02' => ['name' => 'Tributos sobre Produtos e Revenda de Software', 'children' => [
                        '4.02.02.001' => 'ICMS sobre produtos',
                        '4.02.02.002' => 'ISS/ICMS sobre revenda de software',
                    ]],
                    '4.02.03' => ['name' => 'PIS/COFINS', 'children' => [
                        '4.02.03.001' => 'PIS sobre faturamento',
                        '4.02.03.002' => 'COFINS sobre faturamento',
                    ]],
                    '4.02.04' => ['name' => 'IBS', 'children' => [
                        '4.02.04.001' => 'IBS sobre vendas e serviços',
                    ]],
                    '4.02.05' => ['name' => 'CBS', 'children' => [
                        '4.02.05.001' => 'CBS sobre faturamento',
                    ]],
                    '4.02.06' => ['name' => 'Devoluções e Cancelamentos', 'children' => [
                        '4.02.06.001' => 'Devoluções de vendas',
                        '4.02.06.002' => 'Cancelamentos e estornos',
                    ]],
                    '4.02.07' => ['name' => 'Descontos Incondicionais Concedidos', 'children' => [
                        '4.02.07.001' => 'Descontos incondicionais concedidos',
                    ]],
                    '4.02.08' => ['name' => 'DAS – Simples Nacional / MEI', 'children' => [
                        '4.02.08.001' => 'DAS – Simples Nacional',
                        '4.02.08.002' => 'DAS – MEI (SIMEI)',
                    ]],
                ]],
                '4.03' => ['name' => 'Outras Receitas Operacionais', 'children' => [
                    '4.03.01' => ['name' => 'Recuperações e Reembolsos', 'children' => [
                        '4.03.01.001' => 'Recuperação de custos e despesas',
                        '4.03.01.002' => 'Reembolsos de garantia/seguro',
                        '4.03.01.003' => 'Venda de sucata/ativos',
                    ]],
                    '4.03.02' => ['name' => 'Outras Receitas', 'children' => [
                        '4.03.02.001' => 'Outras receitas operacionais',
                    ]],
                ]],
                '4.04' => ['name' => 'Receitas Financeiras', 'children' => [
                    '4.04.01' => ['name' => 'Receitas Financeiras', 'children' => [
                        '4.04.01.001' => 'Juros e multas recebidas',
                        '4.04.01.002' => 'Descontos obtidos',
                        '4.04.01.003' => 'Rendimentos de aplicações financeiras',
                        '4.04.01.004' => 'Variação cambial ativa',
                    ]],
                ]],
            ]],

            '5' => ['name' => 'Custos', 'type' => AccountType::Cost, 'children' => [
                '5.01' => ['name' => 'Custos dos Serviços Prestados (CSP)', 'children' => [
                    '5.01.01' => ['name' => 'Mão de Obra Técnica Direta – CLT', 'children' => [
                        '5.01.01.001' => 'Salários e proventos',
                        '5.01.01.002' => 'Encargos sociais',
                        '5.01.01.003' => 'Benefícios',
                        '5.01.01.004' => 'Pró-labore de sócios técnicos',
                    ]],
                    '5.01.02' => ['name' => 'Serviços Técnicos de Terceiros – PJ/PF', 'children' => [
                        '5.01.02.001' => 'Subcontratados e autônomos técnicos (PJ)',
                        '5.01.02.002' => 'Serviços técnicos de pessoa física',
                    ]],
                    '5.01.03' => ['name' => 'Peças e Componentes Aplicados em OS', 'children' => [
                        '5.01.03.001' => 'Peças e componentes aplicados em OS',
                    ]],
                    '5.01.04' => ['name' => 'Insumos e Consumíveis Técnicos', 'children' => [
                        '5.01.04.001' => 'Insumos e consumíveis técnicos',
                    ]],
                    '5.01.05' => ['name' => 'Deslocamento, Diárias e Estadias em Atendimentos', 'children' => [
                        '5.01.05.001' => 'Deslocamento e combustível em atendimentos',
                        '5.01.05.002' => 'Diárias e estadias',
                    ]],
                    '5.01.06' => ['name' => 'Infraestrutura de Entrega', 'children' => [
                        '5.01.06.001' => 'Cloud e hospedagem (entrega)',
                        '5.01.06.002' => 'APIs e serviços de terceiros (entrega)',
                    ]],
                ]],
                '5.02' => ['name' => 'Custo das Mercadorias e Softwares Vendidos', 'children' => [
                    '5.02.01' => ['name' => 'Custo dos Produtos Vendidos (CPV)', 'children' => [
                        '5.02.01.001' => 'Produtos para revenda (hardware/peças)',
                        '5.02.01.002' => 'Frete e custos de aquisição de mercadorias',
                    ]],
                    '5.02.02' => ['name' => 'Custo de Software Revendido (CSV)', 'children' => [
                        '5.02.02.001' => 'Licenças de software de terceiros',
                        '5.02.02.002' => 'Assinaturas/renovações de software de terceiros',
                        '5.02.02.003' => 'Royalties e repasses de licenciamento',
                    ]],
                ]],
                '5.03' => ['name' => 'Perdas e Ajustes de Estoque', 'children' => [
                    '5.03.01' => ['name' => 'Perdas e Obsolescência', 'children' => [
                        '5.03.01.001' => 'Perdas e obsolescência de estoque',
                    ]],
                    '5.03.02' => ['name' => 'Ajustes de Inventário', 'children' => [
                        '5.03.02.001' => 'Ajustes de inventário',
                    ]],
                ]],
            ]],

            '6' => ['name' => 'Despesas', 'type' => AccountType::Expense, 'children' => [
                '6.01' => ['name' => 'Pessoal e Benefícios (Administrativo/Comercial)', 'children' => [
                    '6.01.01' => ['name' => 'Pessoal CLT', 'children' => [
                        '6.01.01.001' => 'Salários e proventos',
                        '6.01.01.002' => 'Encargos sociais',
                        '6.01.01.003' => 'Benefícios (VR/VA, saúde, seguro)',
                        '6.01.01.004' => 'Pró-labore',
                        '6.01.01.005' => 'Treinamento e desenvolvimento',
                        '6.01.01.006' => 'Recrutamento e seleção',
                    ]],
                    '6.01.02' => ['name' => 'Serviços de Terceiros PJ', 'children' => [
                        '6.01.02.001' => 'Serviços de terceiros PJ – administrativo',
                        '6.01.02.002' => 'Serviços de terceiros PJ – comercial',
                    ]],
                ]],
                '6.02' => ['name' => 'Ocupação e Infraestrutura', 'children' => [
                    '6.02.01' => ['name' => 'Aluguel', 'children' => [
                        '6.02.01.001' => 'Aluguel',
                    ]],
                    '6.02.02' => ['name' => 'Condomínio e IPTU', 'children' => [
                        '6.02.02.001' => 'Condomínio e IPTU',
                    ]],
                    '6.02.03' => ['name' => 'Energia Elétrica', 'children' => [
                        '6.02.03.001' => 'Energia elétrica',
                    ]],
                    '6.02.04' => ['name' => 'Água e Saneamento', 'children' => [
                        '6.02.04.001' => 'Água e saneamento',
                    ]],
                    '6.02.05' => ['name' => 'Internet e Telefonia Fixa', 'children' => [
                        '6.02.05.001' => 'Internet e telefonia fixa',
                    ]],
                    '6.02.06' => ['name' => 'Limpeza e Conservação', 'children' => [
                        '6.02.06.001' => 'Limpeza e conservação',
                    ]],
                    '6.02.07' => ['name' => 'Manutenção Predial', 'children' => [
                        '6.02.07.001' => 'Manutenção predial',
                    ]],
                    '6.02.08' => ['name' => 'Segurança', 'children' => [
                        '6.02.08.001' => 'Segurança',
                    ]],
                ]],
                '6.03' => ['name' => 'Tecnologia e Sistemas', 'children' => [
                    '6.03.01' => ['name' => 'Softwares e Assinaturas SaaS', 'children' => [
                        '6.03.01.001' => 'Softwares e assinaturas SaaS',
                    ]],
                    '6.03.02' => ['name' => 'Hospedagem e Cloud (Administrativo)', 'children' => [
                        '6.03.02.001' => 'Hospedagem e cloud (administrativo)',
                    ]],
                    '6.03.03' => ['name' => 'Domínios e E-mails', 'children' => [
                        '6.03.03.001' => 'Domínios e e-mails',
                    ]],
                    '6.03.04' => ['name' => 'Ferramentas de Produtividade', 'children' => [
                        '6.03.04.001' => 'Ferramentas de produtividade',
                    ]],
                    '6.03.05' => ['name' => 'Segurança da Informação', 'children' => [
                        '6.03.05.001' => 'Segurança da informação',
                    ]],
                    '6.03.06' => ['name' => 'Suprimentos de Informática (Uso Interno)', 'children' => [
                        '6.03.06.001' => 'Suprimentos de informática (uso interno)',
                    ]],
                    '6.03.07' => ['name' => 'Telefonia Móvel e Dados', 'children' => [
                        '6.03.07.001' => 'Telefonia móvel e dados',
                    ]],
                ]],
                '6.04' => ['name' => 'Comercial e Marketing', 'children' => [
                    '6.04.01' => ['name' => 'Anúncios e Mídia Paga', 'children' => [
                        '6.04.01.001' => 'Anúncios e mídia paga',
                    ]],
                    '6.04.02' => ['name' => 'Agência e Marketing', 'children' => [
                        '6.04.02.001' => 'Agência e marketing',
                    ]],
                    '6.04.03' => ['name' => 'Comissões de Vendas', 'children' => [
                        '6.04.03.001' => 'Comissões de vendas',
                    ]],
                    '6.04.04' => ['name' => 'Eventos e Feiras', 'children' => [
                        '6.04.04.001' => 'Eventos e feiras',
                    ]],
                    '6.04.05' => ['name' => 'Brindes', 'children' => [
                        '6.04.05.001' => 'Brindes',
                    ]],
                    '6.04.06' => ['name' => 'CRM e Prospecção', 'children' => [
                        '6.04.06.001' => 'CRM e prospecção',
                    ]],
                ]],
                '6.05' => ['name' => 'Administrativas e Gerais', 'children' => [
                    '6.05.01' => ['name' => 'Contabilidade', 'children' => [
                        '6.05.01.001' => 'Contabilidade',
                    ]],
                    '6.05.02' => ['name' => 'Jurídico', 'children' => [
                        '6.05.02.001' => 'Jurídico',
                    ]],
                    '6.05.03' => ['name' => 'Consultorias', 'children' => [
                        '6.05.03.001' => 'Consultorias',
                    ]],
                    '6.05.04' => ['name' => 'Materiais de Escritório', 'children' => [
                        '6.05.04.001' => 'Materiais de escritório',
                    ]],
                    '6.05.05' => ['name' => 'Correios e Mensageria', 'children' => [
                        '6.05.05.001' => 'Correios e mensageria',
                    ]],
                    '6.05.06' => ['name' => 'Deslocamento Administrativo', 'children' => [
                        '6.05.06.001' => 'Deslocamento administrativo',
                    ]],
                    '6.05.07' => ['name' => 'Seguros', 'children' => [
                        '6.05.07.001' => 'Seguros',
                    ]],
                    '6.05.08' => ['name' => 'Associações e Entidades', 'children' => [
                        '6.05.08.001' => 'Associações e entidades',
                    ]],
                ]],
                '6.06' => ['name' => 'Logística e Entregas', 'children' => [
                    '6.06.01' => ['name' => 'Fretes sobre Vendas', 'children' => [
                        '6.06.01.001' => 'Fretes sobre vendas',
                    ]],
                    '6.06.02' => ['name' => 'Transporte e Motoboy', 'children' => [
                        '6.06.02.001' => 'Transporte e motoboy',
                    ]],
                    '6.06.03' => ['name' => 'Embalagens', 'children' => [
                        '6.06.03.001' => 'Embalagens',
                    ]],
                ]],
                '6.07' => ['name' => 'Depreciação e Amortização', 'children' => [
                    '6.07.01' => ['name' => 'Depreciação e Amortização', 'children' => [
                        '6.07.01.001' => 'Depreciação do imobilizado',
                        '6.07.01.002' => 'Amortização do intangível',
                    ]],
                ]],
                '6.08' => ['name' => 'Despesas Financeiras', 'children' => [
                    '6.08.01' => ['name' => 'Juros Passivos', 'children' => [
                        '6.08.01.001' => 'Juros passivos',
                    ]],
                    '6.08.02' => ['name' => 'Tarifas Bancárias', 'children' => [
                        '6.08.02.001' => 'Tarifas bancárias',
                    ]],
                    '6.08.03' => ['name' => 'Taxas de Cartão de Crédito/Débito', 'children' => [
                        '6.08.03.001' => 'Taxas de cartão de crédito/débito',
                    ]],
                    '6.08.04' => ['name' => 'Taxas de Gateway/PIX', 'children' => [
                        '6.08.04.001' => 'Taxas de gateway/PIX',
                    ]],
                    '6.08.05' => ['name' => 'Antecipação de Recebíveis', 'children' => [
                        '6.08.05.001' => 'Antecipação de recebíveis',
                    ]],
                    '6.08.06' => ['name' => 'IOF', 'children' => [
                        '6.08.06.001' => 'IOF',
                    ]],
                    '6.08.07' => ['name' => 'Variação Cambial Passiva', 'children' => [
                        '6.08.07.001' => 'Variação cambial passiva',
                    ]],
                    '6.08.08' => ['name' => 'Perdas com Inadimplência/PCLD', 'children' => [
                        '6.08.08.001' => 'Perdas com inadimplência/PCLD',
                    ]],
                    '6.08.09' => ['name' => 'Descontos Financeiros Concedidos', 'children' => [
                        '6.08.09.001' => 'Descontos financeiros concedidos',
                    ]],
                ]],
                '6.09' => ['name' => 'Tributos e Taxas fora do Faturamento', 'children' => [
                    '6.09.01' => ['name' => 'IRPJ', 'children' => [
                        '6.09.01.001' => 'IRPJ',
                        '6.09.01.002' => 'Adicional de IRPJ',
                    ]],
                    '6.09.02' => ['name' => 'CSLL', 'children' => [
                        '6.09.02.001' => 'CSLL',
                    ]],
                    '6.09.03' => ['name' => 'IPTU', 'children' => [
                        '6.09.03.001' => 'IPTU',
                    ]],
                    '6.09.04' => ['name' => 'Taxas Estaduais e Municipais', 'children' => [
                        '6.09.04.001' => 'Taxas estaduais e municipais',
                    ]],
                ]],
                '6.10' => ['name' => 'Outras Despesas e Não Recorrentes', 'children' => [
                    '6.10.01' => ['name' => 'Multas', 'children' => [
                        '6.10.01.001' => 'Multas',
                    ]],
                    '6.10.02' => ['name' => 'Indenizações', 'children' => [
                        '6.10.02.001' => 'Indenizações',
                    ]],
                    '6.10.03' => ['name' => 'Perdas com Baixa de Ativos', 'children' => [
                        '6.10.03.001' => 'Perdas com baixa de ativos',
                    ]],
                    '6.10.04' => ['name' => 'Despesas Não Dedutíveis', 'children' => [
                        '6.10.04.001' => 'Despesas não dedutíveis',
                    ]],
                    '6.10.05' => ['name' => 'Contingências', 'children' => [
                        '6.10.05.001' => 'Contingências',
                    ]],
                    '6.10.06' => ['name' => 'Outras Despesas Não Recorrentes', 'children' => [
                        '6.10.06.001' => 'Outras despesas não recorrentes',
                    ]],
                ]],
            ]],
        ];
    }
}
