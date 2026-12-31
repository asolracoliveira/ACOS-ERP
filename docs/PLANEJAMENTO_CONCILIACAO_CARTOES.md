# Planejamento — Conciliação de cartões (evolução)

> Documento de planejamento (31/12/2026). **Etapa 1 implementada no commit `993fad5` (D-128)**; Etapa 2 (taxa de antecipação separada) permanece pendente.
> Registra o desenho aprovado pelo usuário para o próximo bloco e as etapas futuras, para não perder decisões.

## Etapa 1 — Escopo aprovado

### Campos na venda e na OS
- **Identificador/NSU da adquirente** (opcional) no Pedido de venda, na Venda e na OS (Ordem de serviço).
- **Hora da venda** (opcional) para exibição/filtro no relatório; o relatório da InfinitePay traz `Data e hora`.
  - Casamento automático continua pela **data exata (dia)**; a hora fica como filtro/coluna (avaliar uso para desempate no futuro).

### Cadastro do adquirente — plano de recebimento
- **Plano de recebimento:**
  - `Na hora` — compensa no mesmo dia; antecipa todas as parcelas;
  - `D+N dias úteis` — ex.: `1 Dia Útil`; data prevista = data da venda + N dias úteis, pulando sábados, domingos e **feriados nacionais**;
  - `Sem antecipação (por parcela)` — débito em D+1 e crédito em parcelas (ex.: 30/60/90 dias), com agenda de liquidações.
- **Dias úteis** configuráveis (ex.: 1).
- **Antecipação:** `Incluída nas taxas` / `Cobrada à parte` (esta última fica para a Etapa 2) / `Não se aplica`.
- Regra de status na importação:
  - data de compensação gravada = **data prevista** calculada (ex.: venda 23/12 + 1 dia útil = 24/12);
  - se a importação ocorrer **na data prevista ou depois** → **Conciliado**;
  - se ocorrer **antes** → **Pendente** até a data prevista;
  - `Na hora` → compensação no mesmo dia.

### Modelo de lançamento
- **1 linha por venda** na Conciliação de cartões, com a quantidade de parcelas (ex.: `3x`).
- Por trás, **agenda de recebíveis**:
  - planos `Na hora` / `D+N dias úteis` → **1 liquidação** com o valor total na data prevista;
  - planos `Sem antecipação` → **N liquidações** (parcelas) com vencimentos previstos;
  - a linha da venda mostra o status geral (`Previsto`, `Parcialmente conciliado`, `Conciliado`).
- Relatórios de adquirentes que mandam uma linha por venda casam com a venda; os que mandam por parcela casam com a liquidação/parcela.

### Previsto × Realizado
- Guardar separadamente:
  - **Previsto:** venda + tabela de taxas (bruto, taxa %, taxa R$, líquido, compensação prevista);
  - **Realizado:** importado da adquirente (bruto, taxa real % e R$, líquido, bandeira, NSU/identificador, plano, status, compensação).
- Exibir os dois lados e a diferença.

### Casamento e importação
- **Casamento automático** por: **data da venda exata (dia) + adquirente + bandeira + quantidade de parcelas + valor bruto + valor líquido**.
  - Se houver **uma única venda pendente** compatível → vincula automaticamente e atualiza o mesmo registro (não duplica).
  - Se houver **mais de uma venda idêntica pendente** → escolha manual (o campo Identificador/NSU na venda permite casamento único quando preenchido).
  - Linha sem venda correspondente → **“Sem vínculo”** para revisar/vincular manualmente depois; ao vincular, atualiza o mesmo registro, sem duplicar.
  - Reimportação é idempotente.
  - Relatório da InfinitePay sem coluna `Adquirente`: usa o adquirente selecionado no modal ou o único adquirente ativo.
- **Relatório nativo InfinitePay** já reconhecido (Data e hora, Meio - Meio/Bandeira/Parcelas, Valor (R$), Líquido (R$), Taxa Aplicada - Valor(R$), Plano, Status, Identificador, NSU).

### Relatório para conferência (pré-importação)
- Gerar **somente os previstos** nos formatos **CSV, Excel (.xlsx), OFX e PDF**.
- Sem logos, imagens de bandeiras ou cards — somente texto e valores.
- Filtros: emissão de/até, adquirente, bandeira, forma, plano (e status quando aplicável).
- Colunas: Data/Hora, Venda, Adquirente, Forma, Bandeira, Parcelas, Bruto previsto, Taxa prevista %, Taxa prevista R$, Líquido previsto, Compensação prevista, Plano, NSU/Identificador, Status.
- **OFX:** uma transação por venda/lançamento (`TRNTYPE=CREDIT`, `DTPOSTED` = compensação prevista, `TRNAMT` = líquido previsto, `FITID` = venda, `NAME` = adquirente + bandeira, `MEMO` = venda/plano/NSU).
- Fluxo: botão **Gerar relatório para conferência** antes de importar o arquivo da adquirente.
- Prévia visual aprovada pelo usuário: `Downloads/Exemplos_Conciliacao_ACOS.html` (relatório, OFX e simulação de vínculo manual).

### Vínculo manual (simulação aprovada)
1. Linha importada sem venda compatível fica **Sem vínculo**.
2. Ação **Vincular venda** abre modal com candidatos previstos e comparativo Previsto × Realizado.
3. Confirmação atualiza o mesmo registro (sem duplicar), com status Conciliado/Pendente conforme a data prevista.
4. Ações **Desvincular/Reabrir** para corrigir.

## Etapa 2 — Antecipação cobrada à parte (não esquecer)
- Adquirentes como Stone (pontual), Getnet, PagBank, Cielo e Ton (conforme plano) cobram a antecipação separadamente do MDR:
  - percentual ao mês sobre o valor antecipado (PagBank/Ton);
  - taxa por dia antecipado de cada parcela (Stone pontual);
  - valor/percentual negociado por venda (Cielo/Getnet).
- Implementar configuração de **taxa de antecipação separada** e o cálculo/registro no previsto e na conciliação, validando a fórmula com **contratos/extratos reais** de cada adquirente usado.
- Pesquisa de referência: InfinitePay (checkout-tap / taxas), Cielo recebimento automático e antecipação, Getnet taxa de antecipação, Ton (1 minuto / 3,99% a.m.), Stone (por dia antecipado / automática), PagBank (agendada/esporádica, 2,99% a.m.).

## Etapa 3 — Contas a Receber (implementado na Etapa 1 o básico; evoluções futuras)
- Para vendas parceladas **sem antecipação** (e possivelmente também para antecipadas), gerar títulos em **Contas a Receber** a partir da agenda de recebíveis:
  - 1 título por liquidação/parcela, com data prevista e **valor líquido previsto** (valor que cairá na conta), vinculado à venda e à conciliação;
  - evitar duplicidade: a venda no cartão gera os títulos por este fluxo (não por outro);
  - ao importar o relatório da adquirente e casar, marcar a liquidação como confirmada/liberada e permitir **conciliar/baixar** o título (conferência manual se o valor liberou);
  - antecipação posterior de uma venda sem antecipação: baixar os títulos antecipadamente com a taxa de antecipação (depende da Etapa 2);
  - definir se o título entra pelo valor líquido ou bruto + taxa como despesa (proposta: líquido, mantendo bruto/taxa na conciliação).
- **Status:** na Etapa 1 (D-128) já são gerados automaticamente os títulos no Contas a Receber pelo valor líquido previsto, com vencimento pela agenda (1 no antecipado; N no sem antecipação) e baixa manual no Contas a Receber. Evoluções futuras: baixa automática/antecipação de títulos com taxa da Etapa 2.
