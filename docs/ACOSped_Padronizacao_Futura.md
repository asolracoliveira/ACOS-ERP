# ACOSped — Padronização futura de camada de painel/CRUD

| Campo | Conteúdo |
|---|---|
| Status | **Documento de planejamento futuro** — não executar agora; foco atual é o ACOS-ERP |
| Data | 26/12/2026 |
| Projeto | ACOSped (`Área de trabalho/ACOSped`) |
| Documentos relacionados | `ACOS_Ecossistema_Visao_e_Arquitetura.md`, `ACOS-ERP_Documento_Mestre.md` |

> Este documento registra a decisão de padronizar futuramente o ACOSped na mesma camada de painel/CRUD do ACOS-ERP (Filament 5 + tema visual ACOS), preservando a identidade visual criada no ACOSped. A migração **não faz parte do ciclo atual**, dedicado ao ACOS-ERP.

---

## 1. Objetivo

- Unificar a camada de backoffice/CRUD/administração dos dois sistemas em **Laravel 13 + Filament 5 + Livewire 4 + Tailwind CSS 4**.
- Reaproveitar o tema visual ACOS (hoje aplicado primeiro no ACOS-ERP) sem perder a identidade já definida no ACOSped.
- Reduzir o custo de manutenção e preparar a futura integração ACOS-ERP ⇄ ACOSped.
- **Não** significa juntar as duas aplicações, compartilhar banco ou reescrever as telas operacionais críticas em Filament só por uniformidade.

---

## 2. Ponto de partida do ACOSped

- Laravel 13, Blade + Alpine.js + Tailwind 4 + Vite.
- Banco atual de desenvolvimento: MariaDB 10.6 (ambiente local em Distrobox `acosped`).
- Fases 0–5 funcionais; Fase 6 (produtos, estoque e fiscal) e Fase 7 (configurações/salão) em andamento.
- Módulos atuais: cardápio, produtos/insumos, adicionais/tamanhos, cardápio público, mesas, PDV, caixa, cozinha/KDS, pedidos, entregas, cadastros (clientes, fornecedores, vendedores, funcionários), relatórios.
- Fiscal planejado: NFC-e/NF-e com `nfephp-org/sped-nfe`, certificado A1, numeração, contingência e armazenamento de XML/protocolo.
- **Atenção:** o diretório atual do ACOSped não está sob Git. Antes de qualquer alteração de UI ou dado: backup completo, inicialização de Git e branch de trabalho.
- Multiempresa atual é frágil (segundo `MODELO-DADOS.md`); precisa ser endurecida antes de escalar ou integrar.

---

## 3. O que migrar para Filament 5/tema ACOS e o que pode permanecer sob medida

Nem toda tela precisa virar Resource do Filament. A divisão proposta:

| Área | Encaminhamento futuro |
|---|---|
| Cadastros administrativos (clientes, fornecedores, vendedores, funcionários, entregadores, categorias, produtos/insumos, configurações, equipe/permissões) | Migrar para **Filament 5** com tema ACOS (Resources/Custom Pages) |
| Relatórios e fechamento | Filament Pages/Widgets + componentes de tabela/filtros, preservando relatórios impressos |
| Login | Página de login customizada do Filament com a identidade ACOS |
| PDV/balcão, mesas/comandas, cozinha/KDS, cardápio público/QR, acompanhamento de pedido | Avaliar caso a caso: podem permanecer como páginas Blade/Livewire/Alpine sob medida (interação rica e operação rápida), usando os mesmos tokens visuais do tema ACOS; não forçar CRUD Filament onde ele atrapalha a operação |
| Emissão de cupom fiscal no PDV | Permanece integrada ao fluxo de venda do ACOSped; a tela/experiência operacional deve priorizar velocidade |

---

## 4. Pré-requisitos para iniciar a migração (quando chegar a vez)

1. **Backup e Git:** copiar o projeto/dump do banco, criar repositório Git privado, branch inicial e tag do estado atual antes de alterar qualquer arquivo.
2. **Documento próprio do ACOSped:** consolidar visão, escopo, modelo de dados e decisões do ACOSped alinhado ao ecossistema ACOS.
3. **Banco:** decidir se o ACOSped migra para PostgreSQL (recomendado para alinhar ao ERP e facilitar operação) ou mantém MariaDB; qualquer mudança de banco precisa de plano de migração/validação à parte.
4. **Multiempresa:** corrigir o isolamento (`tenant_id`/`idu` e consultas) antes de expor novas telas; considerar pivot usuário-empresa/papéis alinhado ao modelo do ERP, adaptado ao porte do ACOSped.
5. **Tema ACOS consolidado:** concluir e validar o tema no ACOS-ERP; só então reutilizar tokens/componentes no ACOSped (copiar CSS/tema documentado ou extrair pacote compartilhado, se compensar).
6. **Contrato de integração:** antes de acoplar dados, escrever a spec de API/eventos (ver documento de ecossistema).

---

## 5. Fases propostas (futuras, não agendadas para agora)

- **F0 — Segurança do legado:** backup + Git + tag + ambiente reproduzível.
- **F1 — Fundação:** instalar Filament 5/Livewire 4/tema ACOS no ACOSped; adaptar login; validar layout.
- **F2 — Cadastros:** migrar cadastros administrativos e configurações para Filament Resources/Custom Pages.
- **F3 — Relatórios/equipe:** relatórios e permissões sob Filament/tema ACOS.
- **F4 — Operação:** manter PDV/mesas/cozinha/cardápio público funcionando; aplicar tema apenas onde agrega valor, sem regressão de velocidade.
- **F5 — Fiscal cupom:** concluir emissão de cupom fiscal no fluxo do PDV (escopo definido no replanejamento fiscal).
- **F6 — Integração:** após contrato definido, integrar com ACOS-ERP (API/eventos).

---

## 6. Regras para não repetir erros

- Não copiar o layout Blade/Alpine do ACOSped para o ACOS-ERP, nem o inverso: o tema ACOS é a linguagem visual compartilhada; o Alpine continua como comportamento local dentro do Filament onde necessário.
- Não duplicar funcionalidades de ERP no ACOSped: contas a pagar/receber, financeiro completo, OS/chamados, estoque completo e relatórios de retaguarda pertencem ao ACOS-ERP.
- Não iniciar a migração do ACOSped antes do backup/Git e sem plano de regressão dos módulos operacionais.
- Não fazer integração por banco compartilhado.
