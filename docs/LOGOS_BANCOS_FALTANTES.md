# ACOS-ERP — Logos de bancos pendentes (busca manual)

Data: 29/12/2026
Status: **19 instituições ativas sem logo** (18 cooperativas de crédito e Ton). As demais 54 instituições ativas já possuem logo funcionando.

## 1. Resumo
- Catálogo atual: **73 bancos ativos** (30 bancos comerciais/múltiplos e Caixa, 25 cooperativas de crédito, 15 IPs/fintechs de varejo, Cora, SumUp e Ton).
- **54 com logo** em `public/images/banks` (todos os arquivos verificados, respondendo HTTP 200).
- **19 sem logo** — exibem apenas o fallback de iniciais em quadradinho cinza. O motivo é que essas instituições (cooperativas singulares/centrais e a Ton) não têm arquivo de logo na base de origem (`logos-bancos-br`).
- Esta lista traz código COMPE, ISPB, cidade/UF, site oficial informado ao BCB (Unicad) e o nome de arquivo sugerido para facilitar a busca manual e o envio.

## 2. Padrão do arquivo necessário
Os logos aparecem com **26 px** nos seletores, **28–32 px** nas listas e **72 px** na prévia da edição.

| Item | Padrão recomendado |
|---|---|
| **Formato preferido** | **PNG com fundo transparente** |
| **Formato alternativo** | **SVG vetorial** (limpo, sem scripts, sem imagens embutidas, sem fontes externas) |
| **Dimensões** | **256 × 256 px** (quadrado 1:1); mínimo 128 × 128 px. Para SVG, `viewBox` quadrado (ex.: `viewBox="0 0 256 256"`). |
| **Enquadramento** | Logo centralizado, ocupando ~80–90% do quadro, sem cortes. |
| **Fundo** | Transparente. O sistema exibe o logo sobre fundo branco em um chip de cantos arredondados; **evite logos totalmente brancos ou muito claros** (eles somem no fundo branco). |
| **Legibilidade** | O logo aparece com 26–32 px na interface. Prefira a versão compacta/símbolo (ou símbolo + nome curto); evite lockups horizontais com textos pequenos. |
| **Peso** | Ideal até **100 KB**; limite de **512 KB** por arquivo (limite do upload na tela). |
| **Formatos aceitos no upload da tela** | PNG, JPG ou WebP (o formulário não aceita SVG por segurança). Enviando para mim, aceito **PNG ou SVG**; SVG será sanitizado antes de entrar no projeto. |
| **Nome do arquivo** | `{ISPB}.{ext}` com os 8 dígitos do ISPB — ex.: `08253539.png` ou `08253539.svg`. Para a **Ton** (sem ISPB): `ton.png` ou `ton.svg`. |
| **Evitar** | Imagens com menos de 128 px, prints de tela, marcas d'água ou versões desatualizadas. |

### Onde salvar / enviar
1. Salve os arquivos com os nomes da tabela na pasta **`/var/home/solrac/Downloads/logos-bancos-faltantes/`** (pasta já criada).
2. Depois me avise (ou anexe os arquivos/um `.zip` aqui na conversa).
3. Ao receber, eu instalo os arquivos em `public/images/banks/` (para SVG, faço a sanitização), atualizo o campo `logo` no banco de dados + fixture/migration, valido na tela e faço o commit.
4. Alternativa imediata: você também pode subir um logo manualmente em **Financeiro › Bancos › Editar banco › Logo** (PNG/JPG/WebP até 512 KB). O envio dos arquivos nomeados é preferível para deixar o catálogo padrão versionado e reproduzível.

## 3. Instituições pendentes (19)

| # | Instituição (apelido / nome no cadastro) | Código | ISPB | Cidade/UF | Site oficial (dados do BCB) | Arquivo sugerido | Enviado? |
|---:|---|---|---|---|---|---|---|
| 1 | **Coopcrece**<br>COOPERATIVA DE ECONOMIA E CRÉDITO MÚTUO DOS ELETRICITÁRIOS E DOS TRABALHADORES DAS EMPRESAS DO SETOR DE ENERGIA - COOPCRECE | 543 | 92825397 | Porto Alegre/RS | https://www.coopcrece.com.br | `92825397.png` | ☐ |
| 2 | **Cooperforte**<br>COOPERFORTE COOPERATIVA DE CRÉDITO E INVESTIMENTOS LTDA | 379 | 01658426 | Brasília/DF | https://www.cf.coop.br | `01658426.png` | ☐ |
| 3 | **Credestiva**<br>COOPERATIVA DE ECONOMIA E CREDITO MUTUO DOS TRABALHADORES PORTUARIOS DA GRANDE VITORIA - CREDESTIVA. | 385 | 03844699 | Vitória/ES | http://credestiva.coop.br | `03844699.png` | ☐ |
| 4 | **Credi&Gente**<br>CREDI&GENTE - COOPERATIVA DE CRÉDITO E INVESTIMENTOS | 440 | 82096447 | Curitiba/PR | https://www.credigente.com.br | `82096447.png` | ☐ |
| 5 | **Credicoamo**<br>CREDICOAMO CREDITO RURAL COOPERATIVA | 010 | 81723108 | Campo Mourão/PR | https://www.credicoamo.com.br | `81723108.png` | ☐ |
| 6 | **Credicoopavel**<br>Cooperativa de Crédito Rural Coopavel | 281 | 76461557 | Cascavel/PR | https://www.credicoopavel.com.br | `76461557.png` | ☐ |
| 7 | **Credisan**<br>CREDISAN COOPERATIVA DE CRÉDITO | 089 | 62109566 | São João da Boa Vista/SP | https://www.credisan.com.br | `62109566.png` | ☐ |
| 8 | **Crediseara**<br>COOPERATIVA DE CREDITO RURAL SEARA - CREDISEARA | 430 | 00204963 | Seara/SC | https://www.crediseara.com.br | `00204963.png` | ☐ |
| 9 | **Credisis**<br>CREDISIS - CENTRAL DE COOPERATIVAS DE CRÉDITO | 097 | 04632856 | Ji-paraná/RO | https://www.credisis.com.br | `04632856.png` | ☐ |
| 10 | **Credufes**<br>COOPERATIVA DE CRÉDITO DOS SERVIDORES DA UNIVERSIDADE FEDERAL DO ESPIRITO SANTO | 427 | 27302181 | Vitória/ES | https://www.credufes.coop.br | `27302181.png` | ☐ |
| 11 | **Crehnor**<br>COOPERATIVA DE CRÉDITO POPULAR DO BRASIL - CREHNOR | 350 | 01330387 | Laranjeiras do Sul/PR | https://www.crehnor.coop.br | `01330387.png` | ☐ |
| 12 | **Independência**<br>INDEPENDÊNCIA COOPERATIVA DE CRÉDITO E INVESTIMENTO - INDEPENDÊNCIA COOPERATIVA DE CRÉDITO | 764 | 04306351 | São Paulo/SP | https://www.coopindependencia.com.br | `04306351.png` | ☐ |
| 13 | **Lar Credi**<br>LAR COOPERATIVA DE CRÉDITO - LAR CREDI | 421 | 39343350 | Medianeira/PR | https://www.larcredi.com.br | `39343350.png` | ☐ |
| 14 | **Servicoop**<br>SERVICOOP - COOPERATIVA DE CRÉDITO DOS SERVIDORES PÚBLICOS ESTADUAIS E MUNICIPAIS DO RIO GRANDE DO SUL | 190 | 03973814 | Porto Alegre/RS | https://www.servicoop.com.br | `03973814.png` | ☐ |
| 15 | **Sulcredi Amplea**<br>COOPERATIVA DE CREDITO SULCREDI AMPLEA | 273 | 08253539 | São Miguel do Oeste/SC | https://amplea.coop.br | `08253539.png` | ☐ |
| 16 | **Sulcredi/Crediluz**<br>Cooperativa de Crédito Rural de Abelardo Luz - Sulcredi/Crediluz | 322 | 01073966 | Abelardo Luz/SC | https://www.sulcrediab.com.br | `01073966.png` | ☐ |
| 17 | **Sulcredi/Ibiam**<br>COOPERATIVA DE CREDITO RURAL DE IBIAM - SULCREDI/IBIAM | 391 | 08240446 | Ibiam/SC | https://www.sulcrediibiam.com.br | `08240446.png` | ☐ |
| 18 | **Ton**<br>Ton | — | — | — | https://ton.com.br | `ton.png` | ☐ |
| 19 | **Uniprime**<br>UNIPRIME CENTRAL NACIONAL - CENTRAL NACIONAL DE COOPERATIVA DE CREDITO | 099 | 03046391 | Londrina/PR | https://www.uniprimecentral.com.br | `03046391.png` | ☐ |

### Observações
- As cooperativas listadas são, em sua maioria, singulares/centrais regionais; os sites da tabela são os informados ao BCB (Unicad) — confira se estão ativos antes de baixar o logo.
- Para **Ton** (marca de conta digital da Stone, registro manual sem código COMPE/ISPB no catálogo), usar `https://ton.com.br` como referência e arquivo `ton.png` ou `ton.svg`.
- Se o logo oficial de alguma cooperativa não estiver disponível no site, me avise que eu avalio uma alternativa (ex.: logo da central/sistema ao qual ela é filiada, quando fizer sentido).
