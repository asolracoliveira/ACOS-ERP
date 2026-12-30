# ACOS-ERP — Design System do Painel (MASTER)

> Fonte da verdade para a UI do ACOS-ERP (painel administrativo).
> Stack: **Laravel 13 + Filament 5.12 + Livewire 4 + Tailwind CSS 4 + Vite**.
> Implementação dos tokens e componentes: `resources/css/filament/admin/theme.css`.
> Decisão registrada no Documento Mestre: **D-036**.

| Campo | Valor |
|---|---|
| Produto | ACOS-ERP — ERP interno multiempresa da ACOtech |
| Direção | App Shell (sidebar escura + área de trabalho clara) + Minimalismo Suíço |
| Dials (UI UX Pro Max) | Variância **3/10** (contido), Movimento **2/10** (sutil), Densidade **8/10** (painel/ERP) |
| Marca | Zinc (neutros) + Amber (acento) — mantida a D-031 |
| Tipografia | Instrument Sans (variável, **auto-hospedada** em `public/fonts/instrument-sans/`) |
| Modo | Somente claro (`darkMode(false)`) |
| Idioma | pt-BR (padrão), rótulos em caixa de frase |

## 1. Princípios

1. **Clareza operacional:** cada tela responde “onde estou, o que posso fazer e o que precisa de atenção”.
2. **Densidade com respiro:** tabelas e formulários compactos, com hierarquia tipográfica e agrupamentos claros.
3. **Acessibilidade primeiro (WCAG 2.2 AA):** contraste ≥ 4,5:1 em texto, foco visível em todos os controles, alvos de toque de 44px, respeito a `prefers-reduced-motion`.
4. **Consistência:** um único conjunto de tokens e componentes; nenhuma cor “solta” em telas novas.
5. **Movimento discreto:** transições de 160ms para feedback de hover/foco; nada de animação decorativa no fluxo de trabalho.
6. **Ícones SVG (Heroicons), nunca emojis**; ícones decorativos com `aria-hidden="true"`.
7. **Português direto:** frases curtas, verbos no infinitivo em ações (“Salvar alterações”, “Gerar conta a receber”) e voz ativa.

## 2. Tokens

Definidos em `:root` no `theme.css`. Use sempre o token semântico, não o hexadecimal cru.

### 2.1 Cores de marca (Zinc)

| Token | Valor |
|---|---|
| `--acos-zinc-50` | `#fafafa` |
| `--acos-zinc-100` | `#f4f4f5` |
| `--acos-zinc-200` | `#e4e4e7` |
| `--acos-zinc-300` | `#d4d4d8` |
| `--acos-zinc-400` | `#a1a1aa` |
| `--acos-zinc-500` | `#71717a` |
| `--acos-zinc-600` | `#52525b` |
| `--acos-zinc-700` | `#3f3f46` |
| `--acos-zinc-800` | `#27272a` |
| `--acos-zinc-900` | `#18181b` |
| `--acos-zinc-950` | `#09090b` |

### 2.2 Cores de marca (Amber)

`--acos-amber-50 #fffbeb` · `100 #fef3c7` · `200 #fde68a` · `300 #fcd34d` · `400 #fbbf24` · `500 #f59e0b` · `600 #d97706` · `700 #b45309` · `800 #92400e` · `900 #78350f`

### 2.3 Superfícies e texto

| Token | Valor | Uso |
|---|---|---|
| `--acos-canvas` | zinc-100 | Fundo do painel |
| `--acos-surface` | `#ffffff` | Cards, seções, tabelas, modais |
| `--acos-surface-subtle` | zinc-50 | Cabeçalho de tabela, hover de linhas |
| `--acos-border` | zinc-200 | Borda padrão de cards/tabelas |
| `--acos-border-strong` | zinc-300 | Inputs e divisores enfatizados |
| `--acos-border-subtle` | zinc-100 | Divisores internos |
| `--acos-text` | zinc-950 | Títulos e valores |
| `--acos-text-secondary` | zinc-700 | Texto de apoio em campos/tabelas |
| `--acos-text-muted` | zinc-600 | Descrições (contraste 7,0:1 no canvas) |
| `--acos-text-subtle` | zinc-500 | Rótulos auxiliares **somente sobre branco** (4,8:1) |
| `--acos-accent` | amber-400 | Destaque sobre fundos escuros |
| `--acos-accent-text` | amber-700 | Eyebrows/rótulos em fundo claro (5,0:1 no branco; 4,6:1 no canvas) |

### 2.4 Status (pares texto/fundo acessíveis)

| Status | Fundo | Texto | Borda |
|---|---|---|---|
| Sucesso | `#ecfdf5` | `#047857` | `#a7f3d0` |
| Atenção | `#fffbeb` | `#b45309` | `#fde68a` |
| Perigo | `#fff1f2` | `#be123c` | `#fecdd3` |
| Informação | `#f0f9ff` | `#0369a1` | `#bae6fd` |
| Neutro | zinc-100 | zinc-600 | zinc-200 |

Nunca use cor como único indicador: badges e mensagens sempre trazem texto (“Em andamento”, “Vencidas: R$ …”).

### 2.5 Tipografia

- Família: `'Instrument Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif` (variável 400–700, com itálicos; arquivos locais em `public/fonts/instrument-sans/`, licença OFL em `OFL.txt`).
- Carregamento: `LocalFontProvider` do Filament apontando para `public/fonts/instrument-sans/instrument-sans.css` — **sem dependência de fonts.bunny.net/Google**.
- Títulos de página: `clamp(1.5rem, 1.25rem + 0.8vw, 1.75rem)`, peso 600, tracking `-0.028em`, entrelinha 1,15.
- Título de seção/card: 15px, peso 600, tracking `-0.01em`.
- Corpo/descrições: 14px (0.875rem) e 12px (0.75rem); entrelinha 1,45–1,5.
- Micro-rótulos (eyebrow, cabeçalho de tabela): 11px, peso 600–700, maiúsculas, tracking `0.05–0.14em`.
- Valores monetários e datas: `font-variant-numeric: tabular-nums` (alinhamento vertical em tabelas e KPIs).
- Base mínima de texto: 12px (0.75rem); nunca texto de corpo abaixo disso.

### 2.6 Espaçamento, raios, sombras e movimento

- Espaçamento base: múltiplos de 4px (0.25rem), grades de 0.5/0.75/1/1.5/2rem.
- Raios: `xs .375rem` · `sm .5rem` · `md .75rem` (inputs/botões) · `lg 1rem` (cards) · `xl 1.25rem` (modais/login) · `full` (badges/avatares).
- Sombras: `xs` (realce sutil), `sm` (cards), `md` (dropdowns/notificações), `lg` (modais).
- Movimento: `--acos-duration: 160ms; --acos-ease: cubic-bezier(0.2, 0.8, 0.2, 1)`. Transições apenas em cor, borda, sombra e pequenos deslocamentos (1–2px). Em `prefers-reduced-motion: reduce`, tudo vira ~0ms.

### 2.7 Foco

- Fundo claro: contorno `2px solid zinc-950` com `outline-offset: 2px`.
- Sidebar/fundo escuro: contorno `2px solid amber-400`.
- Inputs: anel de foco do Filament (ring 2px) em zinc-600/950 + borda de erro em rose.
- Nunca remover foco sem substituto visível.

## 3. Shell e navegação

- **Sidebar escura** (`zinc-950`, largura `17rem` = 272px) fixa à esquerda; sem topbar.
- Cabeçalho: logo ACOS-ERP (marca “A” amber) + seletor de empresa (tenant) exibido **somente quando o usuário tem mais de uma empresa ativa** — com uma única empresa o cabeçalho mostra apenas a marca; rodapé fixo com menu do usuário e fundo sólido zinc-950.
- Grupos de navegação (ordem fixa): **Atendimento → Cadastros → Estoque → Financeiro**; rótulos em 10px maiúsculos/espacados, colapsáveis. Em **Cadastros**: Clientes, Fornecedores, Vendedores, Transportadoras e Funcionários.
- Itens: 14px, peso 500, `min-height: 38px` (44px em toque); hover `white/6%`; ativo `white/9%` + barra lateral amber de 3px + ícone amber + texto branco peso 600.
- Rótulos em **caixa de frase** (`UsesSentenceCaseLabels` nos Resources evita “Ordens De Serviço”).
- Em telas < 1024px: sidebar vira overlay com fundo escurecido + blur leve; botão hambúrguer no topo.
- Sem rolagem horizontal da página: `overflow-x-clip` no shell; tabelas rolam dentro do próprio card.

## 4. Cabeçalho de página e conteúdo

- Área principal: `padding-top 1.25rem`, `padding-bottom 2.5rem`; largura máxima do Filament (`7xl`).
- Breadcrumb 12px zinc-500; título 26–28px; subtítulo 14px zinc-600 (máx. 52rem).
- Ações de cabeçalho alinhadas à direita; botão primário escuro (`zinc-950`).
- Página inicial (`/admin/{empresa}`): título **Visão geral**, subtítulo dinâmico (“Bom dia, Nome · dd/mm/aaaa”, sem exibir o nome da empresa), ação rápida em grade e widgets de Operação/Resumo financeiro (renderizados no servidor, sem lazy loading).

## 5. Componentes

### 5.1 Cards e seções
Borda 1px zinc-200, raio 16px, sombra `sm`, fundo branco. Cabeçalho com padding 15px 20px e divisor zinc-100; conteúdo 20px. Títulos 15px/600; descrições 12px zinc-600. Classe utilitária: `.acos-card`, `.acos-card-header`, `.acos-card-title`, `.acos-card-description`.

### 5.2 KPIs e estatísticas
- Grid responsivo (1→2→3/4 colunas); valor 26–28px peso 600 tabular; rótulo 11px maiúsculo zinc-500; descrição 12px com cor semântica (cinza em zero/neutro, vermelho em atraso, âmbar em pendência, verde em resultado positivo).
- Ícones 20px em zinc-400 (widgets) ou em quadrado 36–40px com fundo suave (ações rápidas/relatórios).
- Hover: borda zinc-300 e sombra `md` (feedback sutil, sem movimento).

### 5.3 Tabelas
- Card com borda/raio 16px e `overflow: hidden`; rolagem horizontal interna (`.fi-ta-content-ctn`).
- Cabeçalho: fundo zinc-50, texto 11px maiúsculo zinc-500 peso 600, borda inferior zinc-200.
- Linhas: padding vertical ~13px; hover zinc-50; tabular nums; divisórias zinc-100.
- **Densidade:** ~10 colunas cabem em 1440px; colunas secundárias nascem ocultas no gerenciador de colunas (ex.: Técnico em Chamados/OS; Plano de contas em Lançamentos) e podem ser reativadas pelo usuário. Cliente/Fornecedor são combinados em uma coluna em Lançamentos.
- Ações de linha: ícones com `aria-label`/tooltip (Editar, Imprimir, Excluir); ações de fluxo (status, faturar) agrupadas em menu “Mais ações” (`ActionGroup`). Ação de conversão de chamado permanece textual.
- Estado vazio contextual: ícone em círculo zinc-100 (52px), título 15px/600, descrição 13px zinc-600 com orientação do próximo passo (ex.: “Cadastre clientes para vincular chamados…”).
- Filtros e busca no topo do card; contagem “Exibindo X a Y de Z” e seletor de linhas por página.
- **Lista de cadastros (padrão ACOSped):** botão de cabeçalho “Novo cliente/fornecedor/vendedor/transportadora/funcionário”; colunas visíveis **Código, Tipo (PF/PJ em badge), Cliente (nome fantasia para PJ), CPF/CNPJ formatado, Telefone formatado (celular/WhatsApp/fixo), Município-UF e Ações**; e-mail, ativo e data de criação ficam ocultos no gerenciador de colunas; ações de linha em ícones (editar âmbar, excluir rose; restaurar/excluir definitivamente quando aplicável). Funcionários: Código, Funcionário, CPF, Cargo, Telefone, Município-UF e Admissão.

### 5.4 Formulários (cadastros no estilo ACOSped)
- Inspirados nos formulários do projeto irmão ACOSped: **um cartão** com cabeçalho “Identificação do cliente/fornecedor/vendedor/transportadora/funcionário”, grade densa de **12 colunas** (`Section::columns(12)->dense()`), ocupando a largura total do conteúdo.
- Labels 11px (0.6875rem) peso 600 zinc-600; obrigatórios com asterisco rose; ajuda 11px zinc-500; erro 11px peso 500 rose junto ao campo.
- Inputs: raio 12px, altura ~38px (44px em toque), fundo branco, borda zinc-300, placeholder zinc-400/500; foco com anel zinc-600 visível; inválido em rose.
- Campos do cadastro de pessoas: Código (vazio = automático; **padrão obrigatório: códigos somente numéricos com zeros à esquerda, ex.: `0001`, para Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras, Produtos (SKU) e Serviços — nunca alfanuméricos/prefixos de letras**; todos os cadastros e o SKU de Produtos já foram convertidos (sem `FOR-`, `VEN-`, `TRA-`, `FUN-`); Serviços seguem o padrão quando houver catálogo próprio; manual único por empresa — no cliente aceita somente números com 4+ dígitos, ex.: `0001`, e não exibe texto de ajuda sob o campo — a regra fica na documentação funcional), Tipo de cliente/fornecedor com alternância PF/PJ ao vivo, Status (Ativo/Inativo), Nome/Razão social, Nome fantasia (PJ), CPF/CNPJ, RG, Data de nascimento, Gênero (PF), Contribuinte, Data de abertura, Inscrições estadual/municipal (PJ), Telefone fixo, E-mail, Celular, WhatsApp, CEP com preenchimento automático, Logradouro, Número, Complemento, Bairro, UF, Município pesquisável e Observações. Fornecedores incluem Tipo de fornecimento; vendedores incluem Comissão (%) e Cupom; funcionários incluem Cargo, Admissão, Salário e Demissão (regra demissão ≥ admissão).
- **Localização:** `LocationService` consulta ViaCEP (CEP → logradouro/bairro/município/UF) ao sair do campo e o IBGE (municípios por UF) no Select pesquisável de Município, com cache (7 dias para CEP, 1 dia para municípios); UF limpa o município ao mudar.
- Ordem do menu Cadastros: Clientes, Fornecedores, Vendedores, Funcionários e Transportadoras (Funcionários antes de Transportadoras).
- Ações (`Cancelar`, `Salvar e inserir novo`, `Salvar`) alinhadas à direita; nas páginas de criação de cadastros, breadcrumb “Cadastro › [Entidade] novo(a)” e títulos “Novo Cliente”, “Novo Fornecedor”, “Novo Vendedor”, “Transportadora nova” e “Novo Funcionário” (com botões “Cancelar”, “Salvar e inserir novo” e “Salvar”); sem subheading na criação (em edição mantém “Atualize os dados cadastrais e salve as alterações.”); primária escura, secundária branca.
- Validação e mensagens vêm do Filament; o valor digitado é preservado após erro.

### 5.5 Botões e links
- Primário: fundo zinc-950, texto branco, raio 12px, peso 600; hover zinc-800; ativo zinc-900.
- Secundário: branco com borda zinc-300; hover zinc-50.
- Ícone: 32–36px, raio 10px, alvo 44px em toque, `aria-label` obrigatório.
- Perigo: paleta rose do Filament.
- Links: zinc-900 com sublinhado zinc-300 que reforça no hover.

### 5.6 Badges
Pílula (`border-radius: full`), 11px peso 600, borda + fundo suave + texto do respectivo status (tabela 2.4). Nunca só a cor.

### 5.7 Modais, dropdowns, notificações e abas
- Modal: raio 20px, sombra `lg`, cabeçalho 17px/600, descrição 13px zinc-600, fundo com overlay zinc-950/55 + blur 2px.
- Dropdown: raio 12px, borda zinc-200, sombra `md`, itens 13px com hover zinc-50.
- Notificações: card branco com borda zinc-200, raio 12px, título 600 e corpo 13px zinc-600.
- Abas (ex.: Itens/Anexos na OS): container branco em pílula com borda zinc-200; item ativo escuro/ambrão conforme tema do Filament.

### 5.8 Dashboard — Ações rápidas
Card no topo com grade 1/2/3 colunas de atalhos filtrados por permissão (`QuickActionsWidget`):
- criar: Abrir chamado, Nova ordem de serviço, Novo cliente, Nova conta a pagar, Nova conta a receber;
- consultar: Relatórios financeiros, Catálogo de produtos; quando o papel não pode criar, exibe “Consultar chamados/ordens de serviço”.
Cada atalho: ícone 38px em quadrado de tom suave (sky/amber/emerald/zinc), título 14px/600, descrição 12px zinc-600, seta que desliza 2px no hover; foco visível.

### 5.9 Relatórios financeiros
- Cabeçalho próprio com eyebrow amber, título e descrição + pill de período.
- Filtros em card (labels 11px maiúsculos, inputs `.acos-input`, botão “Mês atual” com ícone).
- 6 KPIs em grade responsiva; gráfico de barras mensal (verde=receber, rose=pagar) com `role="group"` e `aria-label` resumindo os valores por mês; tabelas com badges de status e valores tabulares.
- Em telas pequenas: coluna única; filtros quebram em linhas; tabelas rolam dentro do card.

### 5.10 Login
Tela dividida: painel esquerdo escuro (zinc-950) com marca, proposta de valor e bullets com pontos amber; painel direito claro com card branco (raio 20px, sombra `md`). Em < 1024px o painel esquerdo é ocultado e a marca aparece acima do formulário. Contrastes: textos claros zinc-300/400 sobre escuro; textos zinc-600/700 sobre claro; eyebrow amber-700. Formulário usa os mesmos tokens de input/botão do painel.

### 5.12 Lista de Clientes — resumo, busca e ações em massa
- Cabeçalho próprio da listagem com breadcrumb no padrão Filament (“Cadastro › Clientes”, 12px, cinza, chevron) sobre o título grande “Clientes” e **cards de resumo** à direita: **Total** (neutro), **Ativos** (verde suave) e **Inativos** (cinza suave), com contadores em tempo real do conjunto filtrado — respeitam **Tipo**, **Município-UF**, **Bairro**, busca e **Registros**; o filtro **Status** não altera os cards porque eles já representam a quebra Total/Ativos/Inativos.
- **Busca ampliada** em card próprio: ícone de lupa, input de 46px com placeholder “Buscar cliente por Nome, Nome fantasia, Razão social, Telefone, CPF ou CNPJ”, botão de limpar quando preenchido, **botão Filtrar**, **botão Alternar colunas** e botão **Novo cliente** à direita — a busca ocupa o espaço restante e recua para acomodar os controles.
- **Alternar colunas e ordem:** botão branco com ícone de colunas e seta abre painel com a lista de colunas de dados na ordem padrão (Código, Cliente, Tipo, CPF/CNPJ, Telefone, Município-UF, E-mail, Ativo e Criado em). Cada linha tem alça de arrastar (`x-sortable`, SortableJS do Filament), checkbox de visibilidade e botões ↑/↓ para teclado/acessibilidade; arrastar ou usar as setas reordena a tabela imediatamente via `ListCustomers::reorderCustomerColumns()`/`moveCustomerColumn()` e `applyTableColumnManager($state, wasReordered: true)`, persistindo ordem e visibilidade na sessão. “Restaurar padrão” restaura ordem e visibilidade originais. Seleção e Ações permanecem fixas; o gatilho nativo do gerenciador de colunas foi desativado para não duplicar.
- **Filtro** (botão branco “Filtrar” com ícone de funil, contador quando ativo e seta) abre painel com **Tipo** (Todos/PF/PJ), **Status** (Todos/Ativos/Inativos), **Município-UF** (opções distintas de cidade/UF dos clientes cadastrados, exibidas como “São Paulo-SP”), **Bairro** (opções distintas de `address_district` dos clientes) e **Registros** (Não excluídos/Incluir excluídos/Somente excluídos), além de “Limpar filtros”; todos combinam-se por E/AND na consulta da tabela, contam no badge e reiniciam a paginação.
- Tabela abaixo em card próprio, sem cabeçalho interno (“Lista de Clientes” e instrução “Clique em Editar…”) e sem barra de ferramentas vazia, com linhas compactas (célula 10px vertical, texto interno sem padding extra — ~43px por linha) e cabeçalhos alinhados à esquerda com os valores das colunas, com colunas Código, Cliente, Tipo (PF/PJ), CPF/CNPJ, Telefone, Município-UF e Ações (ordem padrão do sistema, com Cliente antes de Tipo em todos os cadastros de pessoas); nas Ações, o botão de impressão (ícone de impressora, “Imprimir / PDF”) aparece antes de Editar e abre em nova aba a Ficha de Cadastro A4 do cliente;
- **Ficha de Cadastro do cliente (impressão/PDF):** rota autenticada `/customers/{customer}/print` (Policy `view`), layout A4 com marca ACOS-ERP e empresa, título “Ficha de Cadastro”, dados de identificação diretamente sob o cabeçalho (sem badges duplicados de tipo/situação/contribuinte nem título de seção “Identificação”), contato, endereço e observações, e botão **Imprimir / Salvar PDF** (impressão do navegador). O código do cliente é somente numérico também no cadastro/lista (padrão `0001`, gerado automaticamente ou digitado com 4+ dígitos). as demais colunas são controladas pelo botão “Alternar colunas”, que também define a ordem das colunas de dados (arrastando ou pelas setas), com seleção e Ações fixas nas extremidades.
- Ações em massa no menu **Abrir ações**: **Ativar**, **Inativar**, Excluir selecionados, Restaurar e Excluir definitivamente. Ativar/Inativar visíveis apenas para `admin`/`gestor`, com autorização individual por registro e notificação de confirmação; os cards de resumo atualizam após a ação.

### 5.13 Listas dos demais cadastros (Fornecedores, Vendedores, Transportadoras e Funcionários)
- Replicam o layout da lista de Clientes via trait compartilhado `HasCadastroListHeader` e view `filament.resources.cadastros.pages.list-header`: breadcrumb “Cadastro › [plural]” + título grande, **cards Total/Ativos/Inativos** integrados aos filtros (exceto Status), card de busca com **Filtrar**, **Alternar colunas** (visibilidade + reordenação por arrastar/setas + restaurar padrão) e botão de cadastro, tabela compacta com cabeçalhos alinhados e ações em massa **Ativar/Inativar** (`CadastroBulkActions::toggle()`, visíveis para admin/gestor).
- Filtros por cadastro: **Fornecedores** — Tipo, Status, Fornecimento (Produto/Insumo/Serviço), Município-UF, Bairro, Registros; **Vendedores** e **Transportadoras** — Tipo, Status, Município-UF, Bairro, Registros; **Funcionários** — Status, Cargo (distintos de `position`), Setor (distintos de `department`), Município-UF, Bairro, Registros (sem Tipo PF/PJ).
- Busca adaptada: fornecedor “Nome, Razão social, Telefone, CPF ou CNPJ”; vendedor idem; transportadora “Nome, Telefone, CPF ou CNPJ”; funcionário “Nome, CPF, Cargo, E-mail ou Telefone”. Colunas de Funcionários (Nome, Cargo e Admissão) também passam a ser ocultáveis/reordenáveis no painel de colunas.

### 5.11 Impressão da OS
Documento A4 autônomo (CSS inline) com marca ACOS, dados da empresa/cliente/equipamento, textos de atendimento, tabela de itens, totais, assinaturas e botão “Imprimir / Salvar PDF”; tema claro de alto contraste para papel.

### 5.14 Módulo Vendas — Pedidos de venda e Vendas
- Grupo de navegação **Vendas** com **Pedidos de venda** e **Vendas** (ícones `heroicon-o-clipboard-document-list` e `heroicon-o-shopping-cart`).
- **Pedido de venda:** formulário em **cartão único denso** (12 colunas, padrão dos demais cadastros) com Status* (Orçamento, Pedido, Aberto, Faturado, Em Andamento, Finalizado, Cancelado, Aguardando Peças, Aprovado), cliente, vendedor, data do pedido, prazo de entrega, forma de pagamento (do Financeiro), **Adquirente** (seletor pesquisável com logo, visível e obrigatório somente quando a forma de pagamento é Cartão de Crédito/Débito; quando a empresa não tem adquirente ativo, exibe placeholder “Nenhum adquirente ativo nesta empresa” e o texto de ajuda “Ative a marca desejada em Financeiro › Adquirentes › Novo adquirente.”), **Bandeira** (seletor pesquisável com logo 24 px + `Código — Nome` do catálogo global, visível e obrigatória em Cartão de Crédito/Débito, texto de ajuda “Usada para definir a taxa e a bandeira nas parcelas da Conciliação de cartões.”), condições/prazos de pagamento, parcelas, 1º vencimento, intervalo entre parcelas (dias), desconto e informações da negociação; disposição em quatro linhas (Status/Cliente/Vendedor; Data/Prazo/Forma/Adquirente; Bandeira/Parcelas/Condições/1º vencimento; Intervalo/Desconto/Informações; Condições/prazos com 3 colunas); itens (produto/serviço, descrição, quantidade, valor unitário, custo opcional, subtotal) no Relation Manager “Itens do pedido”, com totais de produtos/serviços/total recalculados menos o desconto. Criação com breadcrumb “Vendas › Pedido de venda novo”, título “Novo Pedido de Venda”, ações alinhadas à direita **Cancelar / Salvar e inserir novo / Salvar** (sem subheading). Edição mantém ações “Confirmar pedido”, “Cancelar pedido” e “Excluir”; itens editáveis até a confirmação (venda gerada) e status editável enquanto não Finalizado/Cancelado.
- **Lista de Pedidos de venda:** mesmo layout das demais listas, **sem cards de resumo**: breadcrumb “Vendas › Pedidos de venda”, título grande, card de busca com **Filtrar** (Status, Forma de pagamento, Registros), **Alternar colunas** (visibilidade + reordenação por arrastar/setas + restaurar padrão) e **Novo pedido de venda**; tabela compacta com todas as colunas ocultáveis, busca por número/cliente/vendedor/forma de pagamento/condições, ações editar/confirmar/cancelar/abrir venda/excluir.
- **Confirmação:** ação **Confirmar pedido** (lista e edição) valida status confirmável (não Finalizado/Cancelado), pedido ainda sem venda, itens, total > 0, forma de pagamento, 1º vencimento e parcelas/intervalo; valida o adquirente (obrigatório em cartão), a bandeira (obrigatória em cartão; `card_brand_id` precisa existir no catálogo) e o limite de parcelas configurado no adquirente; cria uma **Venda** com numeração sequencial por empresa (`#0001`…), copiando todos os dados da negociação (inclusive `acquirer_id` e `card_brand_id`; bandeira fica nula em formas não-cartão) e uma cópia dos itens em `sale_items`, coloca o pedido no status **Pedido** (`confirmed_at`), gera automaticamente as parcelas na **Conciliação de cartões** (`CardReconciliationService::generateFromSale`, idempotente, copiando a bandeira da venda para cada parcela) e gera notificação com o número da venda e a quantidade de parcelas enviadas à conciliação. Após a venda gerada, os itens ficam bloqueados; cancelamento antes da venda leva ao status Cancelado; status permanece editável até Finalizado/Cancelado.
- **Venda:** registro imutável somente leitura com lista (Nº, pedido de origem, cliente, vendedor, data, forma de pagamento, condições/prazos, parcelas, total etc.) e página **Visualizar** com seções Dados da venda, Condições da negociação (todos os prazos, totais, desconto, adquirente, bandeira e informações da negociação), **Conciliação de cartões** (quando a venda gerou parcelas: adquirente, bandeira, parcela, vencimento, valor bruto, taxa, taxa real, quem paga e valor líquido) e Itens da venda. Sem criação/edição/exclusão pela UI.
- **Permissões:** qualquer papel da empresa visualiza; criar/editar/confirmar/cancelar pedidos apenas `admin`/`gestor`; venda apenas leitura para todos os papéis; isolamento por empresa (tenant) em todas as consultas e rotas.
- **Integrações nesta entrega:** a venda usa Forma de pagamento e Adquirente do Financeiro e produtos/serviços do Estoque; vendas confirmadas em Cartão de Crédito/Débito geram automaticamente as parcelas na Conciliação de cartões aplicando a taxa e a regra de quem paga (estabelecimento absorve ou cliente repassa) cadastradas no adquirente; não gera movimentação de estoque nem contas a receber automaticamente (dados da negociação prontos para integração futura).

### 5.15 Meios de pagamento (Financeiro)
- Lista no layout padrão: breadcrumb “Financeiro › Meios de pagamento”, título grande, cards Total/Ativos/Inativos integrados aos filtros (Tipo, Finalidade, busca e Registros; Status fora do resumo), card de busca “Buscar por Nome ou Tipo”, **Filtrar** (Tipo — incluindo Crediário —, Finalidade, Status e Registros), botão **Reordenar** (alterna para “Concluir ordem”), botão **Novo meio de pagamento** — sem “Alternar colunas” nesta lista (a ordem é das linhas, não das colunas), tabela compacta (Nome, Tipo, Finalidade, Ativo, Criado em oculta opcional), ações em ícones e Ativar/Inativar em massa.
- **Ordem dos meios de pagamento por arraste:** no modo Reordenar as linhas ganham alça de arrastar (SortableJS nativo do Filament), instrução “Arraste e solte os registros na ordem.” e a ordem é persistida em `payment_methods.position` (sequencial por empresa), com `position` atribuída automaticamente a novos registros; listas e selects de meios de pagamento (Financeiro e Vendas, via `PaymentMethod::orderedOptions()`) ordenam por `position` e depois `name`, respeitando a ordem configurada aqui. Reordenação permitida para Admin, Gestor e Financeiro.
- Formulário em cartão único “Identificação do meio de pagamento” (12 colunas densas: Nome, Tipo, Finalidade, Ativo); criação com breadcrumb “Financeiro › Meio de pagamento novo”, título “Novo Meio de Pagamento” e botões Cancelar / Salvar e inserir novo / Salvar. **Salvar** (na criação e na edição) e **Cancelar** (na criação e na edição) voltam diretamente para a lista de Meios de pagamento em um clique (sem depender de `history.back()`).
- **Tipo livre com sugestões:** o campo Tipo é texto livre (`TextInput` com `datalist`, máx. 30), sem enum fechado. Sugere os tipos padrão **Dinheiro, PIX, Cartão de Crédito, Cartão de Débito, Transferência Bancária, Boleto, Crediário, VR e Sodexo** mais quaisquer tipos já cadastrados pela empresa (ex.: `PIX Máquina`, `Carteira Digital`, `Sodexo`), permitindo separar no relatório sem misturar. O filtro Tipo da lista é populado dinamicamente pelos tipos existentes + padrões; a busca cobre Nome e Tipo. Nomes continuam únicos apenas entre registros ativos (excluídos podem ser reutilizados).
- **Finalidade (uso):** cada meio tem `purpose` (`PaymentMethodPurpose`: **Ambos**, **Recebimentos**, **Pagamentos**), padrão **Ambos**, editável no formulário. Padrões pré-cadastrados: Crediário → Recebimentos; VR/Sodexo personalizados e CRUD livre → Recebimentos; Dinheiro, PIX, Cartão de Crédito, Cartão de Débito, Boleto e Transferência Bancária → Ambos (ex.: Cartão de Crédito pode pagar fornecedores e receber de clientes). Os selects de direção filtram por finalidade: baixa de lançamento a pagar mostra Ambos+Pagamentos, baixa a receber e forma de pagamento de Pedido de venda mostram Ambos+Recebimentos (`PaymentMethod::orderedOptions($company, direction: ...)`), e os services de baixa/venda validam a finalidade. A lista permite filtrar por Finalidade; `is_system` continua apenas como origem. Migration `2026_12_27_000030` adiciona a coluna e classifica registros existentes.
- **Meios padrão do sistema × personalizados:** cada empresa recebe automaticamente 7 meios pré-cadastrados (Dinheiro, Cartão de Crédito, Cartão de Débito, PIX, Crediário, Boleto e Transferência Bancária) ao ser criada ou pela migration de backfill; eles são totalmente **editáveis, renomeáveis, ativáveis/inativáveis e excluíveis** conforme a necessidade do cliente (sem bloqueios). Empresas podem cadastrar **meios personalizados ilimitados** (ex.: VR, Alelo, Pluxee, PIX Máquina) que seguem as mesmas regras, entram na mesma ordem por arraste e nos selects. A flag `is_system` permanece apenas como origem do registro, sem restringir operações.

### 5.16 Barra de ações em massa (padrão de todas as listas)
- Ao selecionar uma ou mais linhas em qualquer lista com header próprio (Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras, Pedidos de venda, Meios de pagamento, Contas a pagar e Contas a receber), a barra `.fi-ta-header-toolbar` aparece com o menu **Abrir ações** sempre **alinhado à esquerda** (mesma posição do início da tabela), com o mesmo visual em todas as telas: padding 12px 20px, borda inferior e `justify-content: flex-start`.
- Sem seleção, a barra fica oculta. No Meios de pagamento, o botão nativo de reordenar é ocultado individualmente para não duplicar o botão **Reordenar** do header.
- Regra global: `.fi-page:has(.acos-list-header) .fi-ta-header-toolbar { justify-content: flex-start; }` — não alinhar ações em massa à direita.

### 5.17 Contas a pagar e Contas a receber (Financeiro)
- **Dois menus separados** no grupo Financeiro: **Contas a pagar** (`/accounts-payable`, ícone seta para cima, sort 4, escopo `payable`) e **Contas a receber** (`/accounts-receivable`, ícone seta para baixo, sort 5, escopo `receivable`), seguidos de Relatórios financeiros (sort 6). O antigo menu combinado “Contas a pagar e receber” (`/financial-entries`) e seus arquivos foram removidos; os dois recursos compartilham a base abstrata `Concerns\FinancialAccountResource` e as páginas abstratas `Concerns\Pages\CreateFinancialAccountEntry`, `EditFinancialAccountEntry` e `ListFinancialAccountEntries`, cada recurso concreto definindo `direction()` e `getEloquentQuery()` com filtro de tipo (um lançamento do tipo oposto responde 404).
- **Lista no layout padrão:** breadcrumb “Financeiro › Contas a pagar” ou “Financeiro › Contas a receber”, título grande, cards **Total**, **Em aberto** e **Vencidas** (`acos-summary-card--danger`) integrados aos filtros de Vencimento, busca e Registros (Status fora do resumo), busca “Buscar por Descrição, Fornecedor ou Documento” (a pagar) ou “Buscar por Descrição, Cliente ou Documento” (a receber), **Filtrar** (Status, Vencimento — Vencidas, Vencem hoje, Próximos 7 dias, Este mês — e Registros), **Alternar colunas** com arraste/setas, persistência na sessão e “Restaurar padrão”, botão **Nova conta a pagar** / **Nova conta a receber**.
- **Tabela compacta:** Descrição, Fornecedor (a pagar) ou Cliente (a receber), Vencimento (vermelho se vencida em aberto), Valor, Baixado, Saldo e Status; ocultas por padrão: Parcela (`1/3`), Condição, Plano de contas, Documento e Criado em. Valores em `R$ 1.234,56` (`Money::formatCents`). Ações em ícones: **Baixar** (modal com valor padrão = saldo em aberto, data de hoje, meios filtrados pela finalidade da direção — Ambos + Pagamentos em Contas a pagar, Ambos + Recebimentos em Contas a receber —, conta financeira, juros/multa/desconto e observações), **Editar**, **Cancelar**, **Excluir**, **Restaurar** e **Forçar exclusão**; ações em massa Excluir/Restaurar/Forçar exclusão com autorização individual (`authorizeIndividualRecords`). Lançamentos com baixa continuam sem permissão de exclusão/cancelamento.
- **Formulário em cartão único** “Dados da conta a pagar” ou “Dados da conta a receber” (12 colunas densas): Descrição, Número do documento, Data de emissão, Competência, Vencimento, Condição (Eventual/Parcelado/Recorrente), Parcelas/repetições (visível em parcelado/recorrente), Fornecedor (a pagar) ou Cliente (a receber), Conta do plano de contas filtrada por dedução, custo ou despesa (a pagar) e receita (a receber), Valor original, Desconto, Juros, Multa e Observações; na edição ficam editáveis apenas descrição, documento, datas e observações (parte, plano, valor e condição bloqueados). Criação com breadcrumb “Financeiro › Conta a pagar” / “Conta a receber”, título “Nova conta a pagar” / “Nova conta a receber” e botões Cancelar / Salvar e inserir novo / Salvar; **Salvar** volta para a lista do respectivo menu e **Cancelar** é link direto para ela. Edição com título “Editar conta a pagar” / “Editar conta a receber”, subheading “Atualize os dados da conta e salve as alterações.”, ação Excluir no cabeçalho e **Salvar** voltando para a lista do respectivo menu. O tipo é injetado pela página no serviço financeiro (não existe campo/cards/filtro de Tipo nas telas).
- **Dashboard:** os atalhos de criação exibem **Nova conta a pagar** e **Nova conta a receber** (substituindo o antigo “Nova conta”), ambos condicionados à permissão de criação de lançamentos financeiros.
- **Plano de contas (Modelo B):** 7 tipos (`Ativo`, `Passivo`, `Patrimônio líquido`, `Receita`, `Dedução`, `Custo`, `Despesa`), 330 contas padrão por empresa em 4 níveis (sintéticas sem lançamento, analíticas lançáveis), com DAS Simples/MEI, tributos e créditos de todos os regimes, revenda de software de terceiros, CLT/PJ e linhas futuras de recorrência/locação; Ativo/Passivo/PL ficam fora dos selects operacionais.
- **Plano de contas (lista e formulário):** usa o header padrão compartilhado com `showSummaryCards = false` (**sem cards**): breadcrumb “Financeiro › Plano de contas”, busca “Buscar por Código ou Nome”, Filtrar (Tipo, Aceita lançamentos, Status e Registros), Alternar colunas com arraste/setas e “Restaurar padrão”, botão “Nova conta contábil”, tabela compacta (Código, Nome, Tipo em badge com cor por natureza, Conta pai, Aceita lançamentos, Ativa e Criado em oculto opcional) e ações em ícones; formulário em cartão único “Dados da conta contábil” (12 colunas densas) com criação “Nova conta contábil” e edição “Editar conta contábil”, botões Cancelar / Salvar e inserir novo / Salvar (Salvar na edição volta à lista).

### 5.18 Contas financeiras (Financeiro)
- **Lista no layout padrão:** breadcrumb “Financeiro › Contas financeiras”, título grande, cards **Total / Ativas / Inativas** integrados aos filtros (Tipo, busca e Registros; Status fora do resumo), busca “Buscar por Nome, Banco, Agência ou Conta” (inclui nome, razão social e código do banco do catálogo), **Filtrar** (Tipo Conta bancária/Caixa, Status Ativas/Inativas, Registros), **Alternar colunas** com arraste/setas e Restaurar padrão, botão **Nova conta financeira** e tabela compacta com Nome, Tipo em badge, Banco, Conta, Saldo inicial, **Saldo atual** (calculado pelas baixas), Ativa; Agência, Conta contábil e Criado em ocultas opcionais. Ações em ícones Editar/Excluir/Restaurar/Forçar exclusão.
- **Formulário em cartão único “Dados da conta financeira”** (12 colunas densas): Nome, Tipo, **Banco** (seletor pesquisável com logo exibindo somente bancos ativos do catálogo; na edição mantém o banco atual mesmo inativo), Agência, Número da conta, Saldo inicial, Ativa e **Conta do plano de contas** opcional (somente contas analíticas ativas do grupo Ativo). Na lista, a coluna Nome exibe o **logo do banco** ao lado do nome da conta e a coluna Banco exibe o nome do banco vinculado (com fallback para o antigo `bank_name`). Criação “Nova conta financeira” e edição “Editar conta financeira”, breadcrumb próprio, botões Cancelar / Salvar e inserir novo / Salvar, **Salvar** (na criação e na edição) volta à lista e Cancelar é link direto. Exclusão definitiva bloqueada quando a conta possui baixas.

### 5.19 Conexões bancárias e Conciliação bancária (Financeiro)
- **Conexões bancárias (`/bank-connections`, grupo Financeiro, sort 9):** lista no layout padrão com cards **Total / Ativas / Com erro** integrados aos filtros (Provedor, busca e Registros; Status fora do resumo), busca “Buscar por Nome, Instituição ou Conta”, **Filtrar** (Provedor, Status, Registros), **Alternar colunas** com arraste/setas e Restaurar padrão, botão **Nova conexão bancária** e tabela compacta (Nome, Instituição com **logo + nome do banco**, Provedor, Conta financeira, Status em badge, Saldo no banco em `R$ 1.234,56`, Última sincronização `d/m/Y H:i`; Criado em oculta opcional). Ações em ícones: **Sincronizar** (Inter API e C6 API com conta vinculada; consulta saldo/extrato e notifica importados/duplicados), **Importar extrato** (OFX/CSV; modal com upload de arquivo e notificação), **Editar**, **Excluir**, **Restaurar** e **Forçar exclusão**; ações em massa Excluir/Restaurar/Forçar exclusão.
- **Formulário em cartão único “Dados da conexão bancária”** (12 colunas densas): Nome, **Instituição** (seletor pesquisável com logo do catálogo Bancos, somente bancos ativos; na edição mantém o banco atual mesmo inativo), Provedor (Banco Inter — API Banking, Banco C6 — Integração Direta, Importação OFX, Importação CSV), Conta financeira (contas ativas da empresa), Ambiente (Produção/Sandbox), Client ID, Client Secret (oculto, com revelar), Certificado (.crt/.pem) e Chave privada (.key) — Ambiente e credenciais são exibidos para os provedores de API (Banco Inter e Banco C6). Na edição, Client ID vem preenchido e Client Secret/certificado/chave ficam em branco; deixar em branco preserva o valor atual. Títulos “Nova conexão bancária”/“Editar conexão bancária”, breadcrumb “Financeiro › Conexão bancária nova / Conexão bancária”, botões Cancelar / Salvar e inserir novo / Salvar, **Salvar alterações** na edição volta à lista de Conexões bancárias e ação Excluir no cabeçalho da edição. Credenciais salvas criptografadas (`encrypted:array`) e nunca exibidas em listas/logs.
- **Conciliação bancária (`/bank-transactions`, grupo Financeiro, sort 11):** lista no layout padrão com cards **Total / Pendentes / Conciliados**, busca “Buscar por Descrição, Contraparte ou Documento”, **Filtrar** (Conta financeira, Status, Tipo Crédito/Débito), **Alternar colunas** e botão **Importar extrato** (leva a Conexões bancárias); tabela compacta com Data, Conta financeira, Descrição, Contraparte, Categoria, Valor (verde para crédito, vermelho para débito com prefixo `-`), Status em badge; Documento, Origem, Baixa vinculada e Importado em ocultas opcionais. Ações em ícones: **Conciliar** (visível quando há baixas sugeridas de mesmo valor, conta e direção; modal lista a baixa), **Ignorar** (com confirmação) e **Reabrir**.

### 5.20 Bancos — catálogo global (Financeiro)
- **Catálogo (`banks`, global, sem empresa):** **73 bancos ativos** (projeto `logos-bancos-br`, uso nominativo), com **54 logos** em `public/images/banks` (SVG quando disponível, PNG caso contrário) e fallback de iniciais — após varredura oficial do BCB (D-098, removeu 23 sem operação ativa) e curadoria para o público-alvo (D-099/D-100): 30 bancos comerciais/múltiplos e Caixa, 25 cooperativas de crédito (incluindo Cresol/Sicoob/Sicredi/Unicred), 15 IPs/fintechs de varejo, Cora, SumUp e Ton. As 369 instituições fora do foco (SCDs, SCMs, SEPs, DTVMs, corretoras, bancos de investimento/câmbio, financeiras não citadas, estrangeiros/de atacado e corporativos) foram **excluídas permanentemente** em D-100. Cards do catálogo exibem Total 73 / Ativos 73 / Inativos 0. **Logos pendentes:** 54 instituições têm logo e 19 não têm arquivo na base de origem (18 cooperativas singulares/centrais e Ton), exibindo fallback de iniciais; o relatório `docs/LOGOS_BANCOS_FALTANTES.md` lista as pendências com sites e padrão de arquivo (PNG transparente 256×256 ou SVG). campos: nome, código COMPE, ISPB, razão social, logo, instituição de integração mapeada (Inter, Cora, Itaú, Bradesco, Santander, BB, Caixa, Sicoob, Sicredi, Nubank, Mercado Pago, PagBank, InfinitePay, Stone, Ton) e Ativo/Inativo.
- **Lista no layout padrão (`/banks`, grupo Financeiro, sort 3):** cards **Total / Ativos / Inativos** integrados aos filtros (busca e Registros; Status fora do resumo), busca “Buscar por Nome, Código ou ISPB”, **Filtrar** (Status Ativos/Inativos, Registros), **Alternar colunas** com arraste/setas e Restaurar padrão, botão **Novo banco** e tabela compacta (Banco com **logo + nome**, Código, ISPB oculto opcional, Integração, Ativo e Criado em oculto). Ações em ícones Editar/Excluir/Restaurar/Forçar exclusão; exclusão definitiva bloqueada se o banco tiver conta financeira ou conexão bancária vinculada (inclusive excluídas).
- **Formulário em cartão único “Dados do banco”** (12 colunas densas): Nome, Código, ISPB, Razão social, Instituição de integração, Ativo, **Logo** (upload PNG/JPG/WebP até 512 KB em `storage/app/public/bank-logos`) e **Logo atual** (prévia, somente na edição). Títulos “Novo banco”/“Editar banco”, breadcrumb “Financeiro › Banco novo / Banco”, botões Cancelar / Salvar e inserir novo / Salvar (Salvar na edição volta à lista) e Excluir no cabeçalho da edição.
- **Seleção de bancos ativos:** Contas financeiras (campo Banco) e Conexões bancárias (campo Instituição) usam `Select` pesquisável com **logo + nome** (`allowHtml`) exibindo somente bancos ativos; na edição o banco atual aparece mesmo inativo. Nos selects, banco sem logo usa fallback de iniciais; HTML de nomes é escapado. **Tamanhos dos logos (D-102):** **50px** nos seletores (valor selecionado e opções, espaçamento 12px) e nas listas de Contas financeiras, Conexões bancárias e catálogo de Bancos; **72px** (até 200px de largura) na prévia “Logo atual” da edição de banco; o fallback de iniciais acompanha o tamanho. O campo do seletor cresce em altura (~62–68px) e as linhas das tabelas ficam mais altas (~70px).

### 5.21 Responsividade das listas, tabelas e formulários (D-103)
- **Sem rolagem horizontal em desktop/tablet:** nomes de bancos usam `.acos-bank-cell` (inline-flex com logo 50 px + `.acos-bank-cell-name` com `min-width: 0; overflow-wrap: anywhere`) e `TextColumn::wrap()`, quebrando linhas longas em vez de alargar a tabela; colunas secundárias são ocultadas progressivamente via `visibleFrom` (sm ≥ 640 px, md ≥ 768 px, lg ≥ 1024 px, xl ≥ 1280 px, 2xl ≥ 1536 px) conforme a tabela.
- **Colunas por breakpoint (padrão):** Bancos — Código ≥ sm, Integração ≥ md; Contas financeiras — Tipo ≥ md, Conta ≥ lg, Banco/Saldo inicial ≥ xl; Conexões bancárias — Conta financeira ≥ md, Saldo no banco ≥ lg, Provedor/Última sincronização ≥ xl; Conciliação — Conta financeira ≥ md, Contraparte/Categoria ≥ xl; Cadastros — Tipo ≥ sm, Admissão/Telefone ≥ md (telefone ≥ xl), Município-UF/Cargo ≥ xl; Plano de contas — Aceita lançamentos ≥ lg, Conta pai ≥ xl; Produtos — Unidade ≥ xl; Séries — Lote ≥ xl; Movimentações — SKU/Armazém/Custo unitário ≥ xl, Série ≥ 2xl; Vendas — Data/Parcelas ≥ md, Pedido/Vendedor ≥ lg, Pagamento/Condições ≥ xl; Pedidos de venda — Data/Parcelas ≥ md, Vendedor/Venda ≥ xl, Pagamento/Condições ≥ 2xl.
- **Celular (< 640 px) — layout híbrido (D-105):**
  - **Cartões (`stackedOnMobile`) em 16 listas:** Clientes, Fornecedores, Vendedores, Funcionários, Transportadoras, Bancos, **Adquirentes**, Contas financeiras, Meios de pagamento, Conexões bancárias, Produtos, Números de série, Armazéns, Chamados e Ordens de serviço — cada linha vira cartão com rótulos, seleção no topo à direita e ações em linha.
  - **Rolagem horizontal interna em 8 listas de dados densos:** Contas a pagar, Contas a receber, **Conciliação de cartões**, Conciliação bancária, Plano de contas, Movimentações de estoque, Vendas e Pedidos de venda — tabela com largura mínima de 640 px dentro do card (`.fi-ta-content-ctn` com `overflow-x: auto`, `-webkit-overflow-scrolling: touch`, `overscroll-behavior-x: contain` e barra fina estilizada de 6 px), sem rolagem horizontal da página.
  - **Cabeçalho de lista:** busca 100%, Filtrar + Alternar colunas em 50%/50%, botão Novo 100% e painel de filtros alinhado à esquerda; cards de resumo com `min-width: 0`.
  - **Toque:** botões de ação em ícone nas tabelas (`.fi-ta-actions .fi-icon-btn`) têm alvo mínimo de 44×44 px em `pointer: coarse`.
- **Largura total em telas grandes (D-104):** `AdminPanelProvider::maxContentWidth(Width::Full)` remove o limite fixo de 1280 px; o `<main>` ocupa 100% da área após a sidebar (com padding lateral), então em 1920 px a área útil passa a 1584 px e os nomes longos de bancos ficam em uma única linha no desktop.
- **Validação:** auditoria em 22 listas × 1440/1280/1024/768/390 px sem rolagem horizontal; verificação visual em 1920 px (Bancos, Contas financeiras, dashboard) e 1440 px; formulários em 390 px em coluna única com selects de 50 px sem corte.

### 5.22 Catálogo de adquirentes, Adquirentes e Conciliação de cartões (Financeiro)
- **Ordem do menu Financeiro (D-112/D-113):** Plano de contas (1), Contas financeiras (2), Bancos (3), **Catálogo de adquirentes (4)**, **Catálogo de bandeiras (5)**, **Adquirentes (6)**, Meios de pagamento (7), Contas a pagar (8), Contas a receber (9), Relatórios financeiros (10), Conexões bancárias (11), Conciliação de cartões (12), Conciliação bancária (13).
- **Catálogo de adquirentes — global (`/acquirer-brands`, sem empresa):** **13 marcas** pré-cadastradas com códigos 1–13 e logos em `public/images/acquirers` (Bin, Cielo, Clover, Getnet, InfinitePay, Mercado Pago, PagBank, Rede, SafraPay, Stone, SumUp, Ton e **PayPal**), fallback de iniciais e upload PNG/JPG/WebP até 512 KB em `storage/app/public/acquirer-logos`. Lista no layout padrão: cards Total/Ativos/Inativos, busca “Buscar por Nome ou Código”, filtros Status/Registros, Alternar colunas, botão **Nova marca**, tabela compacta com **logo 50 px + nome**, Código, Ativo e Criado em oculto; ações em ícones Editar/Excluir/Restaurar/Forçar exclusão. Formulário “Dados da marca” com Código (automático se vazio), Marca, Ativo, Logo (upload) e Logo atual (prévia 72 px). Títulos “Catálogo de adquirentes”/“Nova marca”/“Editar marca”. Exclusão definitiva bloqueada quando alguma empresa usa a marca (`AcquirerBrandPolicy`). As marcas do catálogo **não aparecem** nas telas operacionais. **PayPal:** instituição de pagamento credenciadora (não banco), com APIs REST oficiais e relatórios de conciliação documentados em `docs/INTEGRACOES_BANCARIAS.md` §7.5; disponível no catálogo para uso via CSV/vendas, sem conector nativo por enquanto.
- **Catálogo de bandeiras — global (`/card-brands`, sem empresa):** **21 bandeiras com logos quadradas** em `public/images/card_brands` (PNG **512×512**; ícones vetoriais rasterizados em alta densidade e badges redesenhados: Cabal azul, Ticket circular vermelha, GreenCard em badge verde com “Green/Card”, Mastercard círculos oficiais): 001 American Express, 002 Visa, 003 Mastercard, 004 Elo, 005 Hipercard, 006 Hiper, 007 Diners Club, 008 Cabal, 010 Alelo, 011 Pluxee, 012 Ticket, 013 VR, 014 Ben, 015 Up, 016 GreenCard, 017 Personal Card, 018 Senff, 019 Pix, 020 Apple Pay, 021 Google Pay e 022 Samsung Pay (Sodexo removida — operação assumida pela Pluxee; código 009 vago) (todos PNG 512×512 quadrados com fallback de iniciais; exibição em caixa 50×50 px com borda e padding 2 px). CRUD no layout padrão: cards Total/Ativos/Inativos, busca “Buscar por Nome ou Código” (case-insensitive e ignorando espaços/hífens: `samsungpay` encontra “Samsung Pay”, `pluxee` encontra “Pluxee”), filtros Status/Registros, Alternar colunas, botão **Nova bandeira**, tabela Bandeira com **logo 50×50 px quadrado com borda e padding 2 px + nome** / Código / Ativo, ações Editar/Excluir/Restaurar/Forçar exclusão e formulário em cartão único “Dados da bandeira” com Código automático/único, Bandeira, Ativo, **Logo** (upload PNG/JPG/WebP até 512 KB em `storage/app/public/card-brand-logos`) e **Logo atual** (prévia 72 px na edição). Exclusão definitiva bloqueada quando a bandeira está vinculada a adquirente ou a taxa de adquirente (`CardBrandPolicy`). No formulário do adquirente, **Bandeiras aceitas** é um multi-select ligado à tabela `acquirer_card_brand`, exibindo **logo 24 px + `Código — Nome`** (ex.: `002 — Visa`).
- **Adquirentes — por empresa (`/acquirers`, escopo de tenant):** cada empresa começa com **zero adquirentes configurados**. Lista no layout padrão: cards Total/Ativos/Inativos da empresa, busca “Buscar por Nome, Código ou Apelido no CSV”, filtros Status/Registros, Alternar colunas, botão **Novo adquirente**, tabela compacta com **logo da marca + nome exibido**, Código, Apelido no CSV (≥ md), Ativo e Criado em oculto; ações em ícones Editar/Excluir/Restaurar/Forçar exclusão. Formulário em cartão único “Dados do adquirente”: **Adquirente do catálogo** (seletor pesquisável com logo 50 px, somente marcas ativas; ao selecionar preenche o Nome exibido com o nome da marca), **Nome exibido** editável (ex.: `InfinityPay Tap`, `InfinityPay Link`), **Código** automático/único por empresa, **Apelido no CSV** (opcional, único por empresa), Ativo, Parcelamento (Sim/Não), Limite de parcelas (1–120; forçado a 1 quando Parcelamento = Não), Prazo (repasse) em dias (1–365, padrão 30), **Logo do catálogo** (prévia 72 px herdada da marca), a seção **Taxas por tipo e parcelas** (Repeater em largura total: **Tipo Crédito/Débito/PIX** — PIX da maquininha —, Parcelas de, Parcelas até, Taxa (%), **Quem paga a taxa?** — Estabelecimento / Cliente —, **Ativo** e **Bandeiras** (multi-select do catálogo; vazio = todas, seleção específica para taxas por bandeira), salvo em `acquirer_fees` com `fee_bearer` padrão `merchant` e bandeiras no pivot `acquirer_fee_card_brand`; a descrição da seção cita “Crédito, Débito ou PIX da maquininha”, bandeiras e fallback. Botão **Gerar parcelas (1x a 12x)** no cabeçalho da seção abre modal com Tipo, Bandeiras, Quem paga, Ativo e mini-grade de taxas por parcela (1x a 12x; em branco não gera), criando/substituindo linhas exatas 1–1 a 12–12 sem sobreposição; o botão **Adicionar taxa** permanece para PIX, débito, faixas e exceções. Validação `validateFeeOverlaps` bloqueia faixas sobrepostas do mesmo tipo para a mesma bandeira/grupo genérico, permitindo bandeiras diferentes e fallback genérico + específica. Resolução em `Acquirer::feeFor(tipo, parcelas, bandeira)`: prioridade para taxa ativa específica da bandeira; fallback para taxa genérica sem bandeiras; sem bandeira informada só casa a genérica) e a seção **Bandeiras aceitas** (multi-select do Catálogo de bandeiras, gravado em `acquirer_card_brand`). É permitido ativar a mesma marca várias vezes na mesma empresa (mesmo logo, nomes/taxas distintos) e repetir marca/nome em outra empresa. Exclusão definitiva bloqueada quando o adquirente tem lançamentos de cartão, pedidos ou vendas (inclusive excluídos). Títulos “Novo adquirente”/“Editar adquirente”; botões Cancelar / Salvar e inserir novo / Salvar (Salvar volta à lista). **Seletores:** `Acquirer::activeOptions($include, $company)` retorna somente adquirentes ativos da empresa com **logo + nome exibido** (`allowHtml`), mantendo o atual mesmo inativo na edição; usado em Vendas, Conciliação e filtros.
- **Conciliação de cartões (`/card-reconciliations`, por empresa):** alimentada por **CSV da adquirente**, **lançamento manual** e **automaticamente pelas vendas confirmadas no cartão**; não há botão de gerar vendas na conciliação. Cards **Total de contas / Total bruto / Total em taxas / Total líquido** integrados a filtros e busca; busca “Buscar por Venda, Adquirente, Bandeira ou Observação”; **Filtrar** (Adquirente da empresa, **Bandeira** do catálogo global por código/nome, Status, Forma de recebimento, Vencimento — Este mês, Mês passado, Próximos 30 dias, Últimos 30 dias — e Registros); **Alternar colunas**; **Novo lançamento** e **Importar CSV**. Tabela compacta: Adquirente (logo + nome), Emissão, Vencimento + “Parcela 1/1”, Forma de recebimento + “Venda - 403”, **Bandeira (logo 50 px + nome; “—” quando não informada)**, **Compensação + status** (Pendente/Conciliado), Valor bruto, **Taxa real** (% calculado + R$, com “Absorvida”/“Repassada” quando houver `fee_bearer`), **Comparação** (Prevista % da taxa ativa para tipo/parcelas/bandeira + diferença em R$ acima/abaixo/Igual à prevista ou “Sem taxa cadastrada”; diferenças de até **R$ 0,01** para cima ou para baixo são tratadas como arredondamento e exibidas como “Igual à prevista”, com `title` discreto explicando o arredondamento; a partir de R$ 0,02 mostra acima/abaixo) e Valor líquido; Criado em oculto. Ações em ícones Conciliar/Reabrir/Editar/Excluir/Restaurar/Forçar exclusão; ação em massa **Conciliar selecionados** e exclusão/restauração.
- **Importação CSV:** colunas obrigatórias Adquirente, Forma de Recebimento (**Crédito, Débito ou PIX**), Emissão, Vencimento, Valor Bruto e **Taxa ou Valor Líquido**; opcionais Venda, **Bandeira**, Parcela (`1/3`), Compensação e Observações; separadores `;`, `,` ou tab. O **Adquirente** é casado primeiro pelo **nome exibido** e depois pelo **apelido CSV** entre os adquirentes ativos da empresa (ex.: `InfinityPay` → InfinityPay Tap; `InfinityPay Link` → InfinityPay Link); sem correspondência, erro “não configurado nesta empresa”. A **Bandeira** é opcional no CSV e casada pelo **nome, código ou apelido usual** do catálogo global, ignorando caixa/acentos/espaços/hífens (`Visa`, `master`→Mastercard, `002`→Visa, `Amex`→American Express, `Diners`→Diners Club, `Apple`/`Google`/`Samsung`→Apple Pay/Google Pay/Samsung Pay); valor vazio fica nulo e valor desconhecido gera erro na linha (“bandeira … não encontrada no catálogo de bandeiras”). Calcula `taxa real % = taxa ÷ bruto × 100`, líquido = bruto − taxa, valida e deduplica por hash; a **taxa prevista** usa a taxa específica da bandeira informada e, se não houver, a taxa genérica sem bandeira. Validação do arquivo e demais regras em pt-BR (`lang/pt_BR/validation.php`, `auth.php`, `passwords.php`, `pagination.php`), com o campo `file` exibindo “O campo Arquivo CSV é obrigatório.”. O importador aceita CSV UTF-8/UTF-16, delimitadores `;`, `,` ou tabulação detectados por amostragem, cabeçalho em qualquer uma das 50 primeiras linhas não vazias (ignorando linhas de título/preâmbulo), aliases extras (data da transação, tipo de pagamento, data de vencimento, número da transação, data de pagamento, valor total, valor a receber etc.), detecta planilhas XLSX/XLS com erro claro e, quando faltam colunas, informa também “Cabeçalhos encontrados: …” e “Separador detectado: …”. **Relatório nativo da InfinitePay** também é reconhecido: `Data e hora` (emissão com hora), `Meio - Meio`, `Meio - Bandeira`, `Meio - Parcelas` (total de parcelas), `Identificador`, `Status`, `Valor (R$)`, `Líquido (R$)`, `Taxa Aplicada - Valor(R$)` (taxa negativa vira valor absoluto), `Plano`/`Origem`/`Dados adicionais` (gravados nas observações). `Vencimento` é opcional (padrão = Emissão). O modal tem o select **Adquirente do arquivo** (logo + nome): usado quando o CSV não tem coluna `Adquirente`; com um único adquirente ativo ele é aplicado automaticamente, com vários é obrigatório escolher. O modal oferece **Baixar modelo padrão de CSV** em `public/templates/conciliacao-cartoes-modelo.csv` (um único modelo padrão atende qualquer adquirente; layouts nativos entram como perfis de mapeamento no importador).
- **Vendas → Conciliação automática:** no Pedido de venda os campos **Adquirente** (ativo da empresa, com logo) e **Bandeira** (catálogo global, com logo) aparecem somente em Cartão de Crédito/Débito; ambos são obrigatórios nesse caso. Ao confirmar, valida adquirente da empresa, bandeira e limite de parcelas, gera as parcelas na conciliação na mesma transação (`sale:{sale_id}:{parcela}`, idempotente) copiando adquirente e bandeira para a Venda e para cada parcela; ao trocar o pedido para forma não-cartão a bandeira é limpa. Absorção: líquido = parcela − taxa; repasse: bruto = `round(parcela ÷ (1 − %/100))`, líquido = parcela. A Venda mostra a seção **Conciliação de cartões**, o adquirente e a bandeira nas condições. A taxa prevista e a geração automática usam a **taxa específica da bandeira** (com fallback para a taxa genérica sem bandeira); a taxa **PIX** cadastrada no adquirente é usada na conciliação PIX (lançamento manual ou CSV) para calcular a taxa prevista; a geração automática por venda permanece restrita a Cartão de Crédito/Débito.
- **Formulário manual:** cartão único 12 colunas com Adquirente, Forma de recebimento (**Crédito, Débito ou PIX**), **Bandeira** (seletor pesquisável com logo 24 px + `Código — Nome`, opcional, catálogo global ativo e mantém a atual mesmo inativa/excluída), Venda, Emissão, Vencimento, Parcela, Total de parcelas, Valor bruto, Taxa, prévias Valor líquido e Taxa real (%), Compensação e Observações; disposição em quatro linhas (Adquirente/Forma/Bandeira; Venda/Emissão/Vencimento/Parcela; Total/Valor bruto/Taxa/Valor líquido; Taxa real/Compensação/Observações). **Escopo:** a conciliação não gera conta a receber/baixa financeira nem vínculo com transação bancária.
- **Responsividade:** Catálogo de adquirentes, Catálogo de bandeiras e Adquirentes usam `stackedOnMobile`; Conciliação de cartões é lista densa com rolagem horizontal interna no celular (tabela mínima de 640 px), cabeçalhos em duas linhas no desktop e padding compacto (`0.4rem`; `0.15rem`, fonte reduzida e coluna Adquirente com 120 px abaixo de 1440 px) para manter todas as colunas e ações visíveis em 1280 px; cards de resumo em grade 2×2 abaixo de 640 px.

## 6. Acessibilidade (checklist WCAG 2.2 AA)

- [x] Contraste de texto ≥ 4,5:1 (pares validados na seção 2).
- [x] Foco visível em botões, links, itens da sidebar, campos, abas e atalhos (nunca `outline: none` sem substituto).
- [x] Navegação por teclado na ordem visual; sidebar com `aria-label`; ícones decorativos com `aria-hidden`.
- [x] Alvos de toque ≥ 44px em dispositivos `pointer: coarse` (botões, inputs, itens da sidebar).
- [x] `prefers-reduced-motion` zera animações/transições.
- [x] Gráfico com resumo textual por mês e rótulos legíveis; cor não é o único indicador (há texto e legenda).
- [x] Mensagens de erro junto ao campo (componente do Filament) e labels sempre visíveis.
- [x] Layout sem rolagem horizontal na página em 390px; tabelas rolam no próprio contêiner.

## 7. Responsividade

| Faixa | Comportamento |
|---|---|
| < 640px | Sidebar em overlay; grids em 1 coluna; listas: busca 100%, Filtrar + Alternar colunas lado a lado, botão Novo 100%; layout híbrido de tabelas — cartões (`stackedOnMobile`) em 16 listas e rolagem horizontal interna (tabela mín. 640 px) em 8 listas densas; ações de cabeçalho quebram linha |
| 640–1023px | Grids em 2 colunas (atalhos, KPIs); sidebar em overlay (até 1023px); tabelas mostram colunas conforme breakpoint (sm/md), sem rolagem horizontal |
| 1024–1279px | Sidebar fixa 272px; conteúdo em 1–2 colunas conforme página; colunas secundárias das tabelas ocultas por breakpoint (lg/xl), sem rolagem horizontal |
| ≥ 1280px | Conteúdo em largura total (sem limite fixo de 1280 px a partir de D-104 — em 1920 px a área útil é ~1584 px); atalhos em 3 colunas; relatórios em 2 colunas (fluxo + plano de contas) |

## 8. Mapa de implementação

| Arquivo | Papel |
|---|---|
| `resources/css/filament/admin/theme.css` | Tokens e estilos de todos os componentes Filament + classes `.acos-*` |
| `app/Providers/Filament/AdminPanelProvider.php` | Fonte local, favicon, largura da sidebar, grupos de navegação, widgets |
| `app/Filament/Pages/Dashboard.php` | Página “Visão geral” com saudação e data |
| `app/Filament/Widgets/QuickActionsWidget.php` + `resources/views/filament/widgets/quick-actions.blade.php` | Atalhos por permissão |
| `app/Filament/Widgets/OperationsOverviewWidget.php` | Indicadores de chamados e OS |
| `app/Modules/Financeiro/Filament/Widgets/FinancialOverviewWidget.php` | Resumo financeiro do mês |
| `app/Modules/Financeiro/Filament/Pages/FinancialReports.php` + `resources/views/filament/pages/financial-reports.blade.php` | Relatórios financeiros |
| `app/Modules/Financeiro/Models/Bank*.php` + `app/Modules/Financeiro/Services/BankIntegration/*` | Integração bancária: conexões, importações, lançamentos, conector Inter, parsers OFX/CSV e conciliação |
| `app/Modules/Financeiro/Filament/Resources/BankConnectionResource.php` + `BankTransactionResource.php` | Telas Conexões bancárias e Conciliação bancária |
| `app/Modules/Financeiro/Filament/Resources/BankResource.php` + `Models/Bank.php` + `Database/Data/banks.php` + `public/images/banks/*` | Catálogo de Bancos com logos, status e seleção de bancos ativos |
| `app/Modules/Financeiro/Models/Acquirer.php` + `Database/Data/acquirers.php` + `public/images/acquirers/*` + `AcquirerResource.php` | Catálogo global de adquirentes com logos, status e seleção de adquirentes ativos |
| `app/Modules/Financeiro/Models/CardBrand.php` + `CardBrandResource.php` + pivots `acquirer_card_brand` e `acquirer_fee_card_brand` + `public/images/card_brands/*` | Catálogo global de 21 bandeiras com logos, CRUD/upload, seleção múltipla nos adquirentes e taxas por bandeira |
| `app/Modules/Financeiro/Models/CardReconciliation.php` + `Services/CardReconciliationService.php` + `CardReconciliationImportService.php` + `CardReconciliationResource.php` | Conciliação de cartões: lançamentos com bandeira, importação CSV (bandeira opcional), taxa prevista por bandeira, geração a partir de vendas e conciliação |
| `app/Filament/Concerns/UsesSentenceCaseLabels.php` | Rótulos em caixa de frase nos Resources |
| `app/Modules/Core/Filament/Support/CadastroForm.php` | Formulário ACOSped compartilhado dos cadastros (12 colunas, CEP/UF/Município, PF/PJ) |
| `app/Modules/Core/Services/LocationService.php` | ViaCEP + municípios IBGE com cache |
| `app/Modules/Core/Concerns/HasAutoCode.php` | Código automático sequencial por empresa (`CLI-`, `FOR-`, `VEN-`, `TRA-`, `FUN-`) |
| `app/Filament/Concerns/HasCadastroFormLayout.php` | Ações à direita, subheading e breadcrumb/ação primária “Salvar” nos formulários de cadastro |
| `resources/views/filament/auth/login.blade.php` | Login ACOS |
| `public/fonts/instrument-sans/` | Fonte auto-hospedada + licença OFL |
| `public/favicon.svg` | Favicon ACOS |

## 9. Pré-entrega (obrigatório antes de considerar uma tela pronta)

- [ ] Usa apenas tokens/classes do design system (sem hex solto novo).
- [ ] Título, breadcrumb e rótulos em caixa de frase/pt-BR correto.
- [ ] Foco visível testado por teclado; contraste conferido.
- [ ] Estado vazio e estado com dados revisados.
- [ ] Layout verificado em 390px, 768px e 1440px sem rolagem horizontal de página.
- [ ] `prefers-reduced-motion` preservado (sem animação essencial).
- [ ] Ícones SVG com rótulo acessível quando acionáveis.
- [ ] Assets reconstruídos (`npm run build`) e testes/Pint verdes.
