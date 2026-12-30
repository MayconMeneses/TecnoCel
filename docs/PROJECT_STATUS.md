# Estado do projeto Tecnocel

## Situação atual — 17/12/2026

- 2026-12-30: **PUBLICADO na VPS** (versão f0be125): troca de versão sem erro na tela (T-26). Backup antes; 115 registros conferidos, nenhum mudou. Nesta passagem o site ficou cerca de 2 segundos sem resposta (502), porque o `web` foi refeito uma vez com a configuração nova; no ensaio local, as trocas seguintes não tiveram erro (NOT_RUN na VPS até a próxima publicação).
- 2026-12-30: **PUBLICADO na VPS** (versão 5ced048): resumo do mês clicável (D-119), desconto opcional na venda com preço travado (D-120) e Laravel 13.49. Código aprovado; navegador 234 de 236 na rodada completa, e as duas falhas passaram na repetição. Backup antes; 115 registros conferidos, nenhum mudou; as 16 vendas antigas ficaram com desconto zero. Durante a troca o site respondeu 500 por cerca de 8 segundos: o instalador troca os pacotes do PHP com o site no ar. NOT_RUN: telas com login na VPS e impressora real.
- 2026-12-29: **PUBLICADO na VPS** (versão 3fcbff2): cinco pacotes do PHP com correções de segurança (email-validator, commonmark, html5, carbon e nette/utils); auditoria do Composer sem avisos. Telas 233 de 233. Backup antes; 110 registros conferidos, nenhum mudou. Instalador novo usado pela primeira vez: recarregou o nginx, conferiu `/up` e o site respondeu 200 em todas as consultas feitas de fora durante a troca.
- 2026-12-29: **PUBLICADO na VPS** (versão 1fb2c29): produto apagado volta ao estoque quando a venda ou o custo da OS é anulado (D-118). Regras aprovadas; navegador 232 de 233 na rodada completa. A falha, na tela de usuários, veio da confirmação de senha de 10 minutos, que venceu durante a rodada lenta; repetida em seguida, aprovada. Backup antes; 110 registros conferidos, nenhum mudou. NOT_RUN: telas com login na VPS.
- 2026-12-29: **PUBLICADO na VPS** (versão 94a227a): venda rápida com foto e abas (D-117), correção do nome e exclusão de produto (D-117, D-118). Testes: suíte completa aprovada, navegador 233 de 233, migration aplicada e desfeita sem erro. Backup antes; 110 registros conferidos, nenhum mudou. NOT_RUN: telas com login na VPS.
- 2026-12-29: **PUBLICADO na VPS** (versão 5b30421): a pesquisa da venda mostra a foto do produto ao lado do nome. Backup antes; 107 registros conferidos, nenhum mudou. Refeitos após reiniciar a máquina de testes: abrir, receber e entregar a OS, cupom e segunda via, todos aprovados. A demora anterior era do disco dessa máquina.
- 2026-12-29: **PUBLICADO na VPS** (versão 95ecc1c): cupom da OS em impressora 58 mm (D-114), pesquisa do estoque na venda (D-115) e reposição de produto já cadastrado (D-116). Backup antes; 107 registros de lojas, estoque, movimentos, clientes, ordens e vendas conferidos linha por linha, nenhum mudou. Testes: regras sem falha pendente; navegador 224 de 227, com vendas e versão aprovadas na repetição. A refazer, por decisão do dono: receber e entregar a OS e abrir a OS, que estouraram o tempo na máquina de testes (a versão anterior leva tempo parecido). NOT_RUN: impressora real e telas depois do login no servidor. Próximo: venda rápida, correção do nome e exclusão de produto (D-117 e D-118).
- 2026-12-23: Site comercial, interessados, avisos no Telegram, criação da loja, link de senha, teste de 168 horas e primeira cobrança (D-106 a D-109) prontos e testados no computador, **sem commit e sem publicação**. Há um ambiente local para o dono testar, com Telegram e Mercado Pago simulados. Falta: o teste do dono e a publicação.
- 2026-12-29: **PUBLICADO na VPS** (versão 35fe193): correção de segurança do Livewire (4.4.14), com backup antes. Sem mudança de tela nem de banco.
- 2026-12-25: **PUBLICADO na VPS** (versão b761ffe): link para o dono criar a senha, acesso até o fim do período pago e avisos da cobrança. No mesmo dia, o site comercial foi ligado em mmsystem.tech/tecnocelComercial (Master 85a73fe). Backup feito antes dos dois. Falta provar no servidor o cadastro do site com o aviso no Telegram e o aviso do Mercado Pago.
- 2026-12-25: **D-111 PUBLICADA** (Master 2b4e5dc e site), com backup antes e um pedido fictício entregue no robô: o pedido do site chega completo no robô do Telegram próprio do Tecnocel, a tela de interessados e a frase saíram, e a loja nova recebe link para criar a senha.
- 2026-12-25: Mensalidade testada com a conta de teste do Mercado Pago e corrigida: quem cancela com o mês pago usa até o fim do período (D-110). **Sem commit e sem publicação.** O aviso enviado pelo próprio Mercado Pago só se prova no servidor.
- 2026-12-23: **PUBLICADO na VPS** (versão 7a81041): 14 bibliotecas atualizadas pelos avisos de segurança (T-25), auditoria sem avisos; botão "Pagar no Mercado Pago" corrigido (o navegador barrava a ida ao pagamento). Nenhuma loja estava ligada à cobrança, então nenhum cliente foi afetado.
- 2026-12-22: Administrador pode ser o técnico responsável (D-94); exclusão definitiva de loja pelo Master (D-95); mesmo e-mail em mais de uma loja só com liberação do Master, com escolha da loja no login (D-96). EV-D94 a EV-D96.
- 2026-12-22: Logo pedida no primeiro acesso por loja, com exceção só da loja de apresentação (D-91); administrador exclui usuário (D-92); termo de garantia vai direto para a impressora e sugestões de pesquisa em lista (D-93). EV-D91 a EV-D93.
- 2026-12-20: Docker Desktop de volta; testes de navegador rodaram pela primeira vez desde dezembro. Corrigidos: limite do botão de pagar a mensalidade (dividia contagem com os relatos de CSP), banco descartável dos testes sem o papel da plataforma e testes desatualizados pelas D-67, D-87 e D-90.
- 2026-12-20: Pix com tipo da chave (celular vira +55, CPF/CNPJ conferidos, e-mail e aleatória), abertura mais leve e logo não pedida só na instalação de apresentação (D-67, D-87, D-90; EV-D67b e EV-D90b).

- O sistema já está em uso por um cliente, conforme informação confirmada pelo responsável do projeto.
- Essa atualização registra o estágio de uso, mas não declara encerrados os gates, auditorias ou ressalvas técnicas documentados no histórico. Eles permanecem válidos até serem atualizados com novas evidências.
- Nenhum dado ou acesso ao ambiente do cliente é publicado neste repositório.

Controle de continuidade (§41). Atualizar ao fim de cada etapa. Última atualização: 2026-12-17 (situação operacional; histórico técnico atualizado até 2026-12-10) (lotes 6.3 a 6.7, EV-6.3 a EV-6.7 e T-15; lote 6.2 e Podman, EV-6.2 e T-14; lote 6.1, EV-6.1; pré-gate da Fase 5, EV-PREGATE-5; lote 5.4, EV-5.4; lote 5.3, EV-5.3; lote 5.2, EV-5.2; catálogo de indicadores aprovado, D-29; pré-gate da Fase 4, EV-PREGATE-4; lotes 4.1 e 4.4, EV-4.1 e EV-4.4; pré-gate da Fase 3, EV-PREGATE-3; lotes 3.1 a 3.5, EV-3.1 a EV-3.5; pré-gate da Fase 2, EV-PREGATE-2; lotes 2.7 e 2.8, EV-2.7 e EV-2.8; vazamento de conexões, EV-FIX-02; ambiente sem Docker no WSL, T-13).

Marcas: CONFIRMADO = evidência direta. PROVÁVEL = sem fonte consultada na data. DESCONHECIDO = não verificado.

## 1. Resumo

- **2026-11-18, ambiente provisório (T-13):** com o Docker indisponível até 2026-12-07, os testes rodam no WSL Ubuntu (`scripts/wsl/provision.sh` e `scripts/wsl/run.sh`). Suíte 651 passed, 2 skipped, 0 failed; Larastan 0; Pint PASS (EV-T13-01). Corrigido: no Docker a suíte rodava como APP_ENV=local, por vazamento do env_file. Navegador NOT_RUN até o Docker voltar.
- **Achados da análise de código (2026-11-18), corrigidos em EV-FIX-01:** 409 nas telas de orçamento; requisição com erro 5xx agora desfaz o que gravou (o commit em erro foi CONFIRMADO por teste); desconto em % guardado em `discount_basis_points`. Pendente: foto órfã após erro 5xx, a limpar pelo job de retenção (G-16). Suíte 658 passed, 0 failed.
- **Lotes 2.7 e 2.8 concluídos sem navegador (EV-2.7, EV-2.8):** bloco "Andamento" com as sete ações de execução; entrega com quem retirou e valor cobrado calculado no servidor; OS entregue congelada no banco (OS-011). Vazamento de conexões da suíte achado e corrigido (EV-FIX-02). Suíte 677 passed, 0 failed. Lotes 2.3 a 2.6 em commit local (sem push); 2.7 e 2.8 sem commit.
- **Pré-gate da Fase 2 no WSL (EV-PREGATE-2):** G2-01 a G2-10 passam no WSL; suíte 678 passed, 0 failed; composer audit sem advisories. O pré-gate achou e corrigiu o valor cobrado visível ao técnico na OS entregue (EV-FIX-03). Gates formais BLOCKED até rodar no Docker com o navegador (T-13, após 2026-12-07).
- **Lote 3.1 concluído sem navegador (EV-3.1):** custos diretos da OS (lançar e anular, só administrador), somente inserção no banco. Suíte 694 passed, 0 failed.
- **D-28 (dono, 2026-11-18):** na v1 o técnico não registra peça usada; o administrador lança peças e custos (resolve G-24).
- **Lote 3.2 concluído sem navegador (EV-3.2):** pagamentos parciais, estornos e ajustes, com chave de idempotência e gatilho de proteção no banco. Suíte 722 passed, 0 failed. Commitado.
- **Lote 3.3 concluído sem navegador (EV-3.3):** view service_order_financials como fonte única das fórmulas por OS (lida também pelo gatilho), faturamento e resultado bruto por período no fuso de Fortaleza. Suíte 733 passed, 0 failed. Commitado.
- **Lote 3.4 concluído sem navegador (EV-3.4):** termo de garantia na entrega, datas separadas, garantia contratual da loja e prazo legal "pendente de definição" até o parecer (G-13). A suíte pegou uma função genérica sobrescrita, corrigida em EV-FIX-04. Suíte 745 passed, 0 failed. Commitado.
- **Lote 3.5 concluído sem navegador (EV-3.5):** retorno em garantia vinculado, cobertura decidida uma vez antes do conserto, conserto coberto sem orçamento e sem dinheiro, custo de garantia em linha própria. Suíte 760 passed, 0 failed. Sem commit.
- **Decisão pendente do dono:** G-25 (garantia sobre garantia; abertura de retorno fora do prazo).
- **Pré-gate da Fase 3 no WSL (EV-PREGATE-3):** G3-01 a G3-09 passam no WSL; suíte 760 passed, 0 failed; composer audit sem advisories. O pré-gate achou e corrigiu a dependência dos testes de período em ano sorteado (EV-FIX-05). Gates formais BLOCKED até o Docker e o navegador (T-13); prazo legal BLOCKED até o parecer (G-13). Commitado.
- **Lote 4.1 concluído sem navegador (EV-4.1):** livro de consentimento por finalidade, tarefa de pós-venda na entrega e opt-out pelo WhatsApp (SAIR/PARAR). Suíte 773 passed, 0 failed. Commitado. Texto do consentimento é rascunho pendente de validação jurídica (P4).
- **Decisões pendentes do dono:** G-25 e G-26.
- **Lote 4.4 concluído sem navegador (EV-4.4):** agendador por loja, envio em três fases (HTTP fora de transação), revalidação no envio, um worker por mensagem, espera crescente e limite de tentativas, interruptor do pós-venda (desligado por padrão, D-09). Suíte 785 passed, 0 failed. Commitado.
- **Pré-gate da Fase 4 no WSL (EV-PREGATE-4):** G4-01 a G4-08 passam no WSL, inclusive dois workers com duas conexões reais; suíte 786 passed, 0 failed; composer audit sem advisories. Gates formais BLOCKED até o Docker (T-13); G4-09 BLOCKED (D-09). Commitado.
- **Lote 5.1 (catálogo de indicadores):** proposta em docs/REPORTS_CATALOG.md, com 14 indicadores (fonte, data do evento, fórmula, inclusões e exclusões) e as decisões R-1 a R-6. Aprovado pelo dono em 2026-11-19 (D-29, resolve G-09).
- **Lote 5.2 concluído (EV-5.2):** consultas dos 14 indicadores na camada Reports, com store_id explícito; faturamento, custos e resultado bruto reaproveitam a fonte da Fase 3. Suíte 789 passed, 0 failed. Sem commit.
- **Lote 5.3 concluído (EV-5.3):** tela de relatórios mensal, anual e por período e exportação CSV com senha recente e registro; G5-04 passa no WSL; a suíte agora para com aviso claro se uma função global de teste se repetir. Suíte 803 passed, 0 failed. Commit dos lotes 5.2 e 5.3 feito.
- **Lote 5.4 concluído (EV-5.4):** conciliação dos relatórios com os livros recontados linha a linha (G5-01) e data do evento com cada OS uma vez (G5-02), passando no WSL; o ajuste agora grava a data pelo mesmo relógio dos outros livros. Suíte 806 passed, 0 failed. Commitado.
- **Pré-gate da Fase 5 no WSL (EV-PREGATE-5):** G5-01 a G5-04 passam no WSL; suíte 806 passed, 0 failed; composer audit sem advisories. Gates formais BLOCKED até o Docker e o navegador (T-13). Commitado.
- **Lote 6.1 concluído no WSL (EV-6.1):** 19 cenários de ameaça revisados contra o código, com 21 testes novos; 3 achados corrigidos (cookie de sessão Secure por padrão, sem rotas storage/{path}, cliente da Meta sem seguir redirecionamento). Suíte 827 passed, 0 failed; composer audit e npm audit sem achados. G6-01 BLOCKED até o Docker e o navegador (T-13); gitleaks NOT_RUN.
- **D-30 (2026-11-19):** relatório por período sem intervalo máximo; resolve G-27.
- **Podman no lugar do Docker (T-14, 2026-11-19):** pilha completa sem root no WSL, com o mesmo compose. Gates G2 a G5 reexecutados: suíte 829 passed no serviço platform e 53 testes de navegador; viraram PASS, menos G3-09 (parecer jurídico) e G4-09 (conta Meta).
- **Lote 6.2 concluído (EV-6.2):** CSP em bloqueio, ZAP baseline sem falha, Trivy e gitleaks; 5 achados corrigidos (PHP sem root, zlib na imagem do banco, cabeçalhos nas respostas de erro e nos estáticos, desfecho da OS na tela). G6-01 a G6-04 PASS; worker e scheduler reais exercitados. Commitado e enviado.
- **D-31 (2026-11-19):** dono aceitou os achados de imagens de terceiros e os avisos baixos do ZAP; resolve G-28. G6-11 é conferido no 6.G.
- **Lotes 6.3 a 6.5 e 6.7 concluídos no Podman (EV-6.3 a EV-6.7):** alertas de segurança por loja e catálogo de auditoria; backup cifrado com chave pública, restauração completa e por loja ensaiadas (G6-05 e G6-06 PASS); ensaio de rollback das migrations (G6-07 PASS); DEPLOYMENT.md, INCIDENT_RESPONSE.md, BACKUP_RECOVERY.md e TRAINING.md. Defeitos achados e corrigidos: janela dos alertas, carga vazia da restauração por loja e reinício do PostgreSQL por processo órfão (init: true). Commitado e enviado.
- **D-35 (2026-11-19):** menu sempre visível, painel com o fluxo das OS e o resumo do mês, visual de bancada pela skill sem-cara-de-ia e modo claro e escuro; homologação atualizada (EV-D35).
- **D-36 (2026-11-19):** relatórios reorganizados (quadros, linhas e tabela; cor só quando o valor pede atenção), botão de tema com lua e sol e a logomarca do dono vetorizada abaixo do nome; corrigida a colisão de sorteio em SecurityAlertsTest (EV-D36).
- **Gate 6.G (2026-11-19, EV-GATE-6): BLOCKED, não é aprovação.** Tudo o que é técnico passa no código atual (suítes, navegador, varreduras, backup e restauração, rollback local e na homologação, smoke). Dois achados corrigidos: volta de versão servia a tela nova (cache de telas) e servidor do banco rodando como root (agora postgres). Falta o que depende do dono ou de terceiros: ensaio de incidente, parecer jurídico, conta Meta, chave pública do backup, aparelhos reais e a revisão de escopo e evidências.
- **D-37 e D-38 (2026-11-19):** login sempre abre o painel; gráficos de lucro e gastos no relatório (resultado bruto, porque despesas gerais da loja não são registradas: G-31 aberto para o dono); ícone da aba com o símbolo da logomarca (EV-D37-D38).
- **Hospedagem (D-34, 2026-11-19):** VPS Hostinger KVM 2 do dono e o endereço tecnocel.mmsystem.tech (registro DNS A criado e conferido). Homologação instalada e no ar em https://tecnocel.mmsystem.tech (EV-6.6): smoke test de fora PASS, outros sites da VPS intactos. Loja "Tecnocel Demonstração" e o primeiro administrador do dono criados por platform:store-create e platform:store-create-admin (senha provisória exibida só no terminal do dono); o dono entrou, trocou a senha e cadastrou o MFA (G6-10 PASS). A VPS tem renovação automática (confirmado pelo dono em 2026-11-20).
- **BLOCKED por decisão ou recurso externo:** G6-08 (ensaio de incidente com o dono); G3-09 (parecer, G-13); G4-09 (conta Meta, D-09); SEC-028 e REQ-M08 (jurídico, G-15, G-16); aparelhos reais (critério 2).
- **D-32 e D-33 (2026-11-19):** alerta de estorno ou ajuste a partir de R$ 500,00 e aviso de versão com 300 por minuto por IP; resolvem G-29 e G-30. Decisões pendentes do dono: G-13, G-15, G-16, G-25 e G-26.
- **Intermitência conhecida:** teste de navegador de remover foto em 375 px (3 em cerca de 12 rodadas; causa provável no envio diferido do Livewire, não confirmada).
- **D-39 (2026-11-20, EV-D39):** abrir OS enxuta no celular (opcionais recolhidos) e orçamento já na abertura, com aprovação no balcão; o atendente pode iniciar o diagnóstico para orçar.
- **D-40 a D-42 e G6-08 (2026-11-20, EV-D40-D42):** fotos da OS até 25 MB e 108 MP; retorno coberto sai com garantia nova (resolve G-25a); ensaio de incidente executado com script (G6-08 PASS, 2 achados); despesas da loja e vendas avulsas de peças e acessórios, com receita total e lucro líquido no relatório, nos gráficos e no CSV (resolve G-31). Homologação em c3ecbeb+D42.
- **D-43 e D-44 (2026-11-20, EV-D43-D44):** garantia legal de 90 dias a partir da retirada (resolve G-13); política LGPD de papéis, incidente e guarda dos dados (resolve G-15 e G-16). A eliminação automática dos dados vencidos é o próximo lote.
- **D-45 (2026-11-20):** pós-venda só para OS consertada (resolve G-26).
- **D-46 (2026-11-20, EV-D46):** eliminação automática diária das fotos vencidas e do conteúdo das mensagens antigas, com simulação e registro por loja; achado 2 do ensaio de incidente aceito pelo dono.
- **D-47 (2026-11-21, EV-D47):** quadro das OS como tela padrão de Ordens de serviço (Pendentes, Em conserto, Retirada e Entregues dos últimos 7 dias), com abas no celular.
- **D-48 (2026-11-21, EV-D48):** "Serviços realizados" passa a contar as peças (estava zerado com orçamento só de peças); quadro das OS sem a coluna Entregues.
- **D-49 (2026-11-21, EV-D49):** detalhe da OS com resumo e ações da etapa no topo; dados completos, fotos, ajustes, custos e histórico recolhidos em "Mais informações (opcional)".
- **D-50 (2026-11-21, EV-D50):** venda de aparelho celular (marca, modelo, estado e IMEI) e aba Estoque ao lado de Vendas: livro de movimentos, baixa automática pela venda, devolução ao anular, alerta de estoque baixo, código de barras e leitor USB ou Bluetooth.
- **D-53 (2026-11-21, EV-D53):** leitura do código de barras pela câmera do celular ao lado dos campos de código (venda, estoque, cadastro e IMEI), com zxing-wasm servido pelo próprio sistema; imagem lida só no aparelho. Banco de teste zerado antes de cada rodada completa (`scripts/podman/gates.sh`).
- **D-55 (2026-11-21, EV-D55):** auditoria: alterações de cliente, dados da loja e item do estoque passam a ficar registradas (quem, quando e o que mudou, sem dado pessoal de cliente) e a tela Auditoria do administrador mostra todas as fontes, paginada.
- **D-51, D-52, D-54 e carrinho da D-53 (2026-11-21, EV-D51-D54):** despesas fixas lançadas no vencimento com reajuste anual; serviços realizados com uma linha por OS e link; excluir cliente (apagar ou anonimizar); carrinho com vários itens, tudo ou nada e sem venda dupla.
- **Correções (2026-11-26, EV-D58b):** testes de relatório que supunham o ano sorteado vazio passam a comparar a variação; busca de cliente e de OS com letras não procura mais telefone, IMEI nem número.
- **D-58 (2026-11-26, EV-D58):** protocolo da OS por ano (001/26), recomeçando em 001 a cada ano por loja; busca por "12/26".
- **D-59 (2026-11-26, EV-D59):** telas que se ajustam a computador, tablet e celular: menu lateral a partir de 1024 px, conteúdo fluido e menu em grade de atalhos no celular.
- **Auditoria (2026-11-27, EV-AUD-2026-11-27):** 8 defeitos de venda, carrinho, busca e escolha do aparelho corrigidos, com testes.
- **Em andamento (2026-11-28), retomar daqui:**
  - D-68 lembrete de fechamento do mês, D-69 instalar pelo navegador e D-70 senha de desbloqueio protegida: prontos e testados (EV-D68, EV-D69, EV-D70).
  - D-67 pagamentos (maquininha com taxas e parcelas, Pix com QR do valor, troco): implementado e testado (EV-D67, EV-D67b), inclusive no comprovante, nas listas e no relatório; QR conferido com leitor e com o app do banco do dono (EV-D67c).
  - D-76 (2026-12-07): o campo da senha de desbloqueio fica sempre na entrada da OS (numérica, padrão ou letras); escrever marca "cliente informou o desbloqueio".
  - D-87 (2026-12-19): logo da loja no primeiro acesso do administrador, no topo do sistema e no termo (cabeçalho e marca d'água); suíte completa 1230 passed e 1 falha (inventário do suporte sem as duas ações novas), corrigida e reconferida no subconjunto (73 passed); navegador claro, escuro, 360 e 1024 px (EV-D87). D-88 (2026-12-19): valor da mensalidade no cadastro da loja do Master, plano base automático, MRR pelo valor da loja; Master 535 testes e navegador com banco descartável. Sem commit.
  - D-89 (2026-12-19): foto opcional nos itens do estoque (uma por item, administrador e atendente, até 10 MB, reduzida a 800 px), na tela do item, na lista e busca do estoque e na venda (item escolhido e linhas do carrinho, inclusive pela leitura do código), por rota protegida só da loja; testes, mutação e navegador claro, escuro, 360 e 1024 px (EV-D89). Sem commit.
  - D-88, valor zero (2026-12-20): mensalidade 0,00 aceita só no Tecnocel; loja sem cobrança não é bloqueada, não paga e não manda 0 ao Mercado Pago (a cobrança automática ligada é cancelada); ao sair do zero, 7 dias para pagar. "Sua mensalidade" mostra "Sem cobrança" sem botão. Master 551 testes, tsc e mutações PASS; Tecnocel testes da mensalidade e mutação PASS; navegador do Tecnocel claro, escuro, 360 e 1024 px PASS; navegador do Master parcial (cadastro com 0,00 e aba Plano PASS; aviso de saída do zero BLOCKED: Docker Desktop desligado e WSL sem internet). Ver EV-D88b.
  - D-90 (2026-12-20): marca nova do Tecnocel no login, no código de 2 fatores e na troca de senha (imagem em tela inteira e cartão), abertura "circuito ligando" na primeira tela depois de entrar, favicon e topo sem logo com o símbolo novo. Testado localmente; sem commit.
  - Entrada e 404 (2026-12-22): o endereço inicial leva ao login (ou ao painel, para quem já entrou), o nome do produto aparece uma vez só no título e endereço inexistente mostra página 404 em português com a marca.
  - D-99 a D-102 (2026-12-22): link para o cliente acompanhar a OS, peça do estoque no custo da OS, comprovante de entrada com assinatura na tela, menu recolhido no celular, "Estoque" no menu e logo livre do botão de tema. Implementado, testado e publicado na versão 6d81dd6 em 2026-12-23 (EV-D99). Três migrations novas.
  - D-103 (2026-12-23): abertura da marca também ao abrir o aplicativo instalado com a sessão ativa. Implementado, testado e publicado na versão 3e0c181 (EV-D103).
  - D-104 (2026-12-23): etiqueta com QR Code para o aparelho, desligada por padrão. Implementado, testado e publicado na versão b156cff (EV-D104 e EV-D105).
  - D-105 (2026-12-23): OS com menos campos à vista e menos passos. Implementado, testado e publicado na versão b156cff (EV-D104 e EV-D105).
  - D-98 (2026-12-22): até 4 fotos opcionais do aparelho recebido já na abertura da OS; implementado, testado e publicado na versão d6aed1f (EV-D98).
  - D-77 (2026-12-10): entrega com dia e hora na OS e aviso no topo das telas 60 minutos antes, com opção de som.
  - D-78 (2026-12-10): estorno de recebimento de fiado e os dez itens médios da auditoria (EV-AUDITORIA-G2).
  - Master único (plano `docs/plan/MASTER_LOJAS.md`, D-79 a D-84, contrato `docs/PLATFORM_API.md`): fases 0 a 2 feitas (fase 2 no Master, commit local e2eeca6 no branch `master-multi-sistema` do monorepo SaaS Restaurante, sem push). **Fase 3 (2026-12-18, EV-MASTER-F3), sem commit:** papel `tecnocel_platform` e tabelas da ligação (T-20), `POST /platform/stores` assinado, chave cifrada, licença com falha aberta, `/readyz`, `/version` e webhook; no Master, cadastro de loja e "Reenviar cadastro". Ponta a ponta local PASS; na homologação NOT_RUN. Fase 3 commitada (d358e5e, local). **Fase 4 (2026-12-19, Modo Suporte, D-85 e T-21), sem commit:** no Master, o link de suporte leva o número do cliente; no Tecnocel, entrada pelo link, usuário Suporte por loja, guarda antes da transação (checkSession a cada 15 s, escrita só da lista fechada e só com o logWrite aceito), máscara de cliente, faixa nas telas, liberação de uma área por vez com a senha do administrador e o e-mail do suporte na Auditoria e no livro do estoque. Testes automatizados PASS; navegador e ponta a ponta local com o Master PASS depois de corrigir o resumo do `logWrite`, que o Master real recusava (EV-FIX-F4-01). "Dar entrada" e "Arquivar" ficam escondidos do suporte por decisão do dono (EV-FIX-F4-02). Ver EV-MASTER-F4. Fase 4 commitada (9d6597f, local). **Fase 5 (2026-12-19, mensalidade, D-86 e T-22), sem commit:** no Master, teste de 7 dias no cadastro, valor por loja e resumo `tecnocel.billingSummary`; no Tecnocel, resumo guardado com a licença (falha aberta), loja bloqueada só com "Sua mensalidade" e OS em consulta (também para o suporte, MFA mantido), tela "Sua mensalidade" com o botão de pagar fora da transação e faixa de atraso e de bloqueio. Suíte 1222 passed, 0 failed; navegador BLOCKED (WSL sem internet); pagamento de teste real BLOCKED (credenciais de teste e https). Fase 5 commitada (2bd9ddd e Master cb2fd42, locais). Depois, o pós-venda do WhatsApp passou a parar na loja bloqueada (G-35 respondida, D-86), commitado em 2e24fc5. Tudo enviado ao GitHub (Tecnocel main 1cd013a; Master no ramo master-multi-sistema). Suíte 1224 passed, 0 failed. Instalado na VPS em 2026-12-19 (versão 1cd013a, só o Tecnocel): smoke PASS e outros sites iguais; a instância da VPS é de apresentação, sem cobrança (dono), sem ligação com o Master. A primeira tentativa rodou o instalador antigo (o `sh` lê o script aos poucos e o `tar` o trocou); o instalador agora roda sempre a versão do pacote. Ver EV-MASTER-F5 e EV-HOMOLOG-1cd013a.
  - D-75 (2026-12-03): o carrinho fica guardado na sessão até finalizar ou desistir ("Desistir da venda"); leitor de IMEI pela câmera lê mais formatos; Laravel 13.45.0 pela falha de validação (T-16). Gates completos PASS (EV-CARRINHO-GUARDADO, EV-IMEI-CAMERA, EV-LARAVEL-13.45).
  - D-72 (2026-12-01): fiado na venda, no carrinho e na OS, aba Fiado com pesquisa, aviso no painel aos 30 dias e de 15 em 15, e a câmera lendo o IMEI em celular e tablet: implementado e testado (EV-D72).
  - D-71 (2026-11-29): o dono confirmou garantia, LGPD e guarda; fotos criptografadas no disco e, com a senha de desbloqueio, guardadas até o fim da garantia (EV-D71).
  - Revisão final de escopo e evidências feita (docs/testing/FINAL_REVIEW.md): escopo e evidências PASS. Para usar de verdade na loja faltam três ações do dono: chave pública do backup no servidor, `APP_KEY` no cofre e o teste em aparelhos reais (docs/testing/REAL_DEVICES.md). WhatsApp e parecer de advogado não impedem o uso na loja do dono.
  - Catálogo de aparelhos atualizado (EV-D61-CAT): iPhone 6s ao 18 Pro Max e Duo, Galaxy A de 2019 a 2026, S10 ao S26, Z, Moto E/G de 2019 a 2026, Redmi/Poco até 2026.
- **D-66 (2026-11-27, EV-D66):** aba Garantias com pesquisa por OS, cliente ou aparelho; termo de garantia do conserto em PDF depois da entrega; valor da peça opcional no orçamento de balcão.
- **D-65 (2026-11-27, EV-D65):** o estilo do painel em todas as telas: cabeçalho com o ícone da seção e ícone da função em cada botão; abas de Vendas e Estoque em pílula.
- **Teste das novidades (2026-11-27, EV-NOV-2026-11-27):** testes de borda e de navegador para D-61 a D-64; um ajuste de semântica (de 0 h às 4 h a saudação é "Boa noite").
- **D-64 (2026-11-27, EV-D64):** estilo de botão por função (principal, padrão, suave, perigo e fantasma, mais enviando e desabilitado), escolhido em 11 sistemas de design; nome completo no Bem-vindo do painel.
- **D-63 (2026-11-27, EV-D63):** painel com saudação, cartão da loja, ações principais em cartões grandes e acesso rápido com ícones; menu com a tela atual em pílula azul; cores da identidade mantidas.
- **D-61, erro de digitação (2026-11-27, EV-D61-SUG):** a pesquisa do aparelho que não acha nada mostra "Você quis dizer" com a forma certa da lista; tocar nela mostra os modelos.
- **D-62 (2026-11-27, EV-D62):** vendas no balcão e receita total no resumo do painel; logo do sistema no termo e na marca d'água até a loja enviar a dela; barra só com a logo.
- **D-61 (2026-11-27, EV-D61):** escolha de tipo, marca, modelo e armazenamento do aparelho na venda, no estoque e na OS, com lista pronta e os modelos que a loja acrescenta; termo de garantia e IMEI só para celular e tablet.
- **D-60 (2026-11-26, EV-D60):** marca d'água com o logotipo da loja no termo de garantia e aviso na venda quando a loja ainda não enviou o logotipo.
- **D-57 (2026-11-24, EV-D57):** logotipo da loja em "Dados da loja" (recodificado, bordas cortadas, 600 px) e no canto direito do cabeçalho do termo de garantia.
- **D-56 (2026-11-24, EV-D56):** venda de aparelho com o cliente do cadastro e termo de garantia em PDF (novo 1 ano, seminovo 6 meses, usado 3 meses), com dompdf 3.1.6.
- **Fila do dono (G-32), concluída em 2026-11-21:** D-51 despesas fixas com reajuste anual; D-52 serviços realizados por OS no relatório; D-53 carrinho (a câmera já foi feita); D-54 excluir cliente (apagar sem OS, anonimizar com OS, só administrador).
- **Próximo:** o que depende do dono: confirmar uma cópia do backup fora da VPS (a cópia diária cifrada roda na VPS desde dezembro) e uma sessão de mesa ao vivo do ensaio de incidente (opcional). Antes de 2027-11: decidir como eliminar os eventos de segurança com 12 meses.

- **Fase 0 (análise e planejamento): concluída em documentação**, com ressalvas da seção 6 (pesquisa externa incompleta).
- **Código: lotes 1.1, 1.2a, 1.2b, 1.3 e 1.4.** Projeto Laravel 13 com Docker compose, classe Money, tenancy e RLS, lojas, auditoria (`security_events`), comandos artisan de plataforma e autenticação (Fortify v1.42.0: login, logout, TOTP e confirmação de senha; tabela `users` com RLS; busca de login por função SECURITY DEFINER; cabeçalhos de segurança com CSP Report-Only). Suíte reconferida pelo coordenador: 257 passed, 2 skipped; Pint 125 arquivos, Larastan 0 erros, composer audit sem advisories.
- **Lotes 1.1 a 1.4 enviados ao GitHub no commit 9584ac8** (repositório privado MayconMeneses/TecnoCel, branch main). **Lote 1.5 concluído (EV-L1.5-01)**, enviado em commit seguinte por pedido do dono. Próximo: Fase 2 (assistência técnica), depois das decisões pendentes da seção 12.
- **Lote 1.5 (EV-L1.5-01):** suíte 304 passed, 2 skipped; Pint 160 arquivos; Larastan 0 erros; composer audit e npm audit limpos. Entregue: matriz de permissões em código (Role, Permission, tabela user_roles, teste contra PERMISSIONS_MATRIX.md), Policies negando por padrão, MFA obrigatório para permissões administrativas com senha recente, gestão de usuários da loja em Livewire, comando platform:store-create-admin, Livewire 4.4.8 com csp_safe=true e nonce por requisição na CSP Report-Only.
- **Lotes 1.6a e 1.6c concluídos (2026-11-14):** 1.6a (layout único D-12 e aviso de nova versão D-24/D-25, EV-L1.6a-01): suíte 321 passed, 2 skipped, 1342 asserções; Pint 167 arquivos; Larastan 0 erros; composer e npm audit limpos; navegador Playwright/Chromium 39/39 PASS. 1.6c (recuperação de MFA por comando do operador, D-26, EV-1.6c): UserResetMfaTest 7 testes PASS; suíte reconferida 321 passed, 2 skipped. 1.6b (clientes e dados da loja) concluído em seguida (EV-1.6b-01).
- **Pendências do lote 1.5 FECHADAS pelo 1.6a:** JavaScript do Livewire executado em navegador real (Chromium); telas a 375 px testadas. **FECHADA pelo 1.6c:** recuperação de MFA do dono único (D-26). Seguem abertas: concorrência da guarda do último administrador sem teste; seção 9 da matriz (demais suposições); colisão de e-mail entre lojas revela a existência do e-mail (inerente a D-07); só Chromium coberto.
- **Pendências abertas do 1.6a:** G-23b — a implantação deve gerar APP_VERSION a cada release (hoje 'dev'); o build do frontend (npm run build) é pré-requisito dos testes que renderizam telas.
- **Repositório Git preparado (EV-GIT-01, 2026-11-14):** `git init -b main`, identidade local do dono, origin https://github.com/MayconMeneses/TecnoCel.git (remoto vazio), gitleaks sem vazamentos, `.env*` fora do índice. O primeiro envio ao GitHub foi pedido pelo dono; commit e push seguem só com ordem explícita.
- **Testes executados:** EV-2026-11-13-01 (lote 1.1), EV-1.2a (Money), EV-1.2b (184 passed, 2 skipped) e EV-L1.3-01 (suíte completa 219 passed, 2 skipped, 589 asserções; Pint 96 arquivos e PHPStan sem erros) em [TEST_EVIDENCE.md](TEST_EVIDENCE.md); saídas em docs/evidence/. RLS-10 e RLS-11 NOT_RUN. Os demais gates seguem em NOT_RUN.
- **Em andamento:** lote 1.5 (papéis, permissões, MFA obrigatório para administradores, Livewire). Evidência do 1.4 (EV-L1.4-01) será registrada em TEST_EVIDENCE.md pelo lote 1.5. T-12 DECIDIDO (EV-T12-CSP). D-24 (aviso de nova versão) registrada em documentação (EV-D24); implementação no lote 1.6a, gates QA-D01 a QA-D06 NOT_RUN.

| Fase | Estado |
| --- | --- |
| 0 — Análise e planejamento | Concluída em documentação (ressalvas na seção 6) |
| 1 — Fundação | **Concluída em 2026-11-14**: lotes 1.1 a 1.6 e gate 1.G com G1-01 a G1-12 em PASS (EV-GATE-1; ressalva: RLS-10 parcial, seção 12) |
| 2 — Assistência | **Em andamento**: lotes 2.1 (abertura e listagem de OS) e 2.2 (motor de estados) concluídos; 2.3 em diante a seguir (seção 13) |
| 3 — Financeiro e garantias | Não iniciada |
| 4 — WhatsApp | **Em andamento**: lotes 4.2 (contas, templates, gateways) e 4.3 (webhook) concluídos; 4.4 em diante a seguir (seção 13) |
| 5 — Relatórios | Não iniciada |
| 6 — Auditoria e produção | Não iniciada |

## 2. Documentos produzidos

Cobertura da lista do §38. Todos nasceram na Fase 0 e descrevem o que será construído, não o que existe.

| Documento | Conteúdo | Situação |
| --- | --- | --- |
| [AGENTS.md](../AGENTS.md) | Instruções centrais para agentes | Criado |
| README.md | Instalação e visão geral | Criado no lote 1.1 |
| [ARCHITECTURE.md](ARCHITECTURE.md) | Arquitetura, módulos, tenancy, RLS, fila, uploads, Docker | Criado |
| [DATABASE_SCHEMA.md](DATABASE_SCHEMA.md) e [database/](database/) | Inventário de tabelas, padrões P1 a P4, detalhes 01 a 07 | Criado |
| [SECURITY_BASELINE.md](SECURITY_BASELINE.md) | Linha de base de segurança | Criado |
| [THREAT_MODEL.md](THREAT_MODEL.md) | 19 cenários, todos NOT_RUN | Criado |
| [PERMISSIONS_MATRIX.md](PERMISSIONS_MATRIX.md) | 36 permissões, transições, regras de teste | Criado |
| [FINANCIAL_RULES.md](FINANCIAL_RULES.md) | Regras e exemplos EX-01 a EX-09 | Criado |
| [WARRANTY_RULES.md](WARRANTY_RULES.md) | Garantia e CDC | Criado, pendente de validação jurídica |
| [WHATSAPP_INTEGRATION.md](WHATSAPP_INTEGRATION.md) | Integração oficial, webhook, fila | Criado, preços e regras da Meta PROVÁVEIS |
| INCIDENT_RESPONSE.md | Resposta a incidentes | A criar na Fase 6 (lote 6.5) |
| BACKUP_RECOVERY.md | Backup e recuperação | A criar na Fase 6 (lote 6.4) |
| [HOSTING_EVALUATION.md](HOSTING_EVALUATION.md) | Comparação de hospedagens | Criado antes de D-11; reavaliar no final |
| [REQUIREMENTS_TRACEABILITY.md](REQUIREMENTS_TRACEABILITY.md) e [requirements/](requirements/) | Índice e TRACE_REQ/SEC/DB/FIN/OS/QA | Criado, contagens do índice desatualizadas |
| [TEST_EVIDENCE.md](TEST_EVIDENCE.md) | Modelo de evidências | Criado, sem evidência |
| [DECISIONS.md](DECISIONS.md) e [decisions/TECHNICAL.md](decisions/TECHNICAL.md) | D-01 a D-22 e T-01 a T-12 | Criado |
| DEPLOYMENT.md | Implantação | A criar na Fase 6 (lote 6.5) |
| [TEST_PLAN.md](TEST_PLAN.md) e [testing/ACCEPTANCE_MATRIX.md](testing/ACCEPTANCE_MATRIX.md) | Estratégia, gates e 30 critérios | Criado |
| [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) e [plan/PHASE_1.md](plan/PHASE_1.md) | Lotes por fase | Criado |
| [research/VERSIONS.md](research/VERSIONS.md), [research/LGPD_ANPD.md](research/LGPD_ANPD.md), [evidence/ENV_CHECK.md](evidence/ENV_CHECK.md) | Pesquisa e ambiente | Criado, com lacunas |

## 3. Decisões (uma linha por decisão)

Detalhes em [DECISIONS.md](DECISIONS.md) e [decisions/TECHNICAL.md](decisions/TECHNICAL.md).

- D-01 sistema único multiempresa, dados isolados por loja. D-02 recusa em um clique leva a pronto para retirada sem conserto. D-03 retorno em garantia sem custo ao cliente, nova OS vinculada.
- D-04 faturamento é o valor recebido. D-05 funcionário registra a aprovação (canal, quem aprovou, versão). D-06 senha do aparelho nunca armazenada.
- D-07 um usuário, uma loja; plataforma sem dados de clientes. D-08 RLS na v1. D-09 pós-venda no WhatsApp previsto, custo confirmado antes. D-10 desenvolvimento em Docker.
- D-11 hospedagem no final. D-12 nome do produto em configuração central. D-13 plataforma só por comandos artisan. D-14 recusa registra só ator e hora.
- D-15 devolver sem conserto. D-16 voltar para conserto antes da entrega. D-17 "a receber" nasce na entrega. D-18 repositório na pasta atual, `vendor` e `node_modules` em volumes.
- D-19 permissões em matriz de código. D-20 NUMERIC(14,2) e `Money` em centavos. D-21 desfazer recusa é nova OS, sem taxa de diagnóstico, quatro métodos de pagamento. D-22 pagamento só após aprovação.
- D-24 aviso de nova versão do sistema (implementação no lote 1.6a).
- T-01 Money. T-02 tenancy e RLS. T-03 Docker próprio. T-04 fila no PostgreSQL. T-05 módulos por domínio. T-06 Fortify e MFA por permissão efetiva. T-07 permissões em código.
- T-08 máquina de estados com `outcome`. T-09 uploads com GD. T-10 ferramentas de qualidade. T-11 lançamentos imutáveis. T-12 CSP e Alpine (DECIDIDO: csp_safe=true, nonce, Report-Only até a Fase 6).

## 4. Implementações, alterações, testes, correções e vulnerabilidades (§41)

- **Implementações:** lote 1.1 (Laravel 13.42.0, PHP 8.5.12, compose com app/web/db/node/worker/scheduler, papéis do banco, Pest, Larastan nível 6, Pint, gitleaks, testes de arquitetura e higiene); lote 1.2a (Money em centavos e teste de float); lote 1.2b (StoreContext, `BelongsToStore`, RLS com FORCE e testes RLS na tabela-sonda).
- **Alterações:** só documentação em `docs/` e este `AGENTS.md`. Em `TRACE_SEC.md` entraram SEC-D01 a SEC-D11 (derivados de D-13, D-19 e T-12).
- **Testes:** 22 de 22 PASS no lote 1.1; /up responde 200; banco sem porta no host; composer audit e npm audit sem advisories; Pint e Larastan sem erros. O plano está em TEST_PLAN.md.
- **Correções:** no 1.2b, a suíte passou a usar o banco `tecnocel_test` de fato (`DB_DATABASE` via `<server force>` e TestDatabaseGuardTest); antes rodava no banco de desenvolvimento (nota no TEST_EVIDENCE.md).
- **Vulnerabilidades:** nenhuma encontrada no lote 1.1 pelas auditorias de dependências e pelo gitleaks (sem histórico git); ausência de achado não prova ausência de falha. Advisories conhecidos das dependências estão em VERSIONS.md: usar Laravel 13.41.0 ou superior e Livewire 4.4.8 ou superior; rodar `composer audit` e `npm audit` no lote 1.1.
- **Ambiente:** Node 24.20.0, npm 11.19.0, Git 2.55.0 e Docker CLI 29.8.2 presentes; PHP, Composer e psql ausentes; motor do Docker parado (ENV_CHECK.md, 2026-11-13).

## 5. Pendências abertas

### Do dono

| Item | Efeito |
| --- | --- |
| ~~Docker de volta~~ LIGADO em 2026-12-20: suíte e testes de navegador rodaram no Docker (EV-DOCKER-1220); resta a instabilidade de tempo do Docker sobre o OneDrive | Bateria de navegador limpa de uma vez só |
| Parecer jurídico: início e prazo da garantia (G-13), papéis LGPD e prazo de incidente (G-15), retenção de dados e fotos (G-16) | G3-09 BLOCKED; textos legais e política de retenção pendentes |
| Preços e regras oficiais da Meta; conta, verificação de negócio, modelo Tech Provider (G-14, G-01c) | Lote 4.5 BLOCKED; pós-venda desligado (D-09) |
| Catálogo de indicadores dos relatórios (G-09) | Lote 5.1 |
| Confirmar que o produto segue sem cobrança, planos e painel comercial (G-10) | Escopo |
| Entrega parcial das fases 1 a 3 antes do restante? (G-12) | Ponto de uso real |
| ~~Segregação de funções (G-05)~~ RESOLVIDO em 2026-11-14 pela D-27: a mesma pessoa aprova, entrega e recebe, com autor registrado | Sem bloqueio; auditoria do autor |
| ~~Notas de versão no aviso (G-23a)~~ RESOLVIDO pela D-25: só o botão Atualizar agora | Lote 1.6a |
| ~~Recuperação de MFA do administrador único~~ RESOLVIDO pela D-26: comando artisan do operador | Lote 1.6c |
| Hospedagem e RPO de 1 h com custo (D-11, G-18c e d) | Lote 6.6 |
| Confirmar as demais suposições da seção 9 de PERMISSIONS_MATRIX.md (segregação já decidida, D-27) e se a loja pode ficar sem administrador | Lote 1.5 |

### Técnicas (DESCONHECIDO, verificar no lote indicado)

1. Compatibilidade de Fortify, Pest 5, Larastan 3, Pint e Livewire 4 com Laravel 13 e PHP 8.5 (lote 1.1 e 1.4).
2. Extensões PHP exigidas pelo Laravel 13 e imagem `php:8.5-fpm` (lote 1.1).
3. Build do Alpine compatível com CSP e Livewire 4 (T-12, lote 1.4).
4. Se o Fortify bloqueia o reuso do mesmo código TOTP na janela (lote 1.4).
5. Comportamento de `after_commit` com fila `database` no Laravel 13 (lote 4.4).
6. Fatos de PostgreSQL usados pela RLS (`set_config` local, `security_invoker`, `SECURITY DEFINER`) e de GD/HEIC: PROVÁVEIS até rodar (lotes 1.2 e 2.3).
7. Requisito de Node do Tailwind 4.3.5 e se o Livewire 4 embute o Alpine (lote 1.1).
8. Advisories de PHP, PostgreSQL, Node, Tailwind e Pest (lote 1.1, com as auditorias).

### Pendências do lote 1.1

- setup.sh (Linux/macOS) não foi testado; só o setup.ps1 rodou.
- Subida limpa (docker compose down -v seguido de nova subida) não foi testada.
- O gitleaks varreu o diretório sem histórico; no repositório preparado foi repetido com --no-git (EV-GIT-01).
- Fortify, Livewire e Tailwind/Alpine ainda não exercitados (lotes 1.3 e 1.4); o ignoreErrors do Larastan para User some no lote 1.3.

## 6. Ressalvas da Fase 0

- **Pesquisa externa incompleta.** Executores falharam por limite de requisições e a busca atingiu o limite no meio do trabalho. VERSIONS.md foi refeito com APIs públicas em 2026-11-13. Não foram lidos em texto oficial: CDC arts. 20 a 26 e 50 completos, LGPD arts. 6, 7, 9, 16, 18, 37 a 42 e 46 a 48, Resolução CD/ANPD 15/2024 (só resumos), tabela oficial de preços da Meta, limites e códigos de erro do WhatsApp. Tudo isso está PROVÁVEL ou POSSÍVEL nos arquivos.
- **WARRANTY_RULES.md e LGPD_ANPD.md** não foram reescritos com as decisões D-03 e posteriores depois da segunda rodada; revisar ao entrar na Fase 3 e antes de qualquer texto legal.
- **Hospedagem:** HOSTING_EVALUATION.md foi escrito antes de D-11 e não será atualizado até o final.

### Inconsistências conhecidas entre documentos

1. RESOLVIDA: VERSIONS.md agora usa `store_id` (D-01) e registra que brick/money não será usado (D-20, T-01: Money próprio em centavos).
2. RESOLVIDA: cenários de THREAT_MODEL.md renomeados para TM-01 a TM-19; referências atualizadas em TEST_PLAN.md e SECURITY_BASELINE.md (TEST_EVIDENCE.md e ACCEPTANCE_MATRIX.md não citavam cenários).
3. RESOLVIDA: REQUIREMENTS_TRACEABILITY.md traz total, itens -M e itens -D por categoria (233 itens no total, contados com rg nos TRACE_*.md).
4. RESOLVIDA: VERSIONS.md prevalece sobre ARCHITECTURE.md quanto ao Livewire 4 (regra mantida; CONFIRMADO em 2026-11-13).
5. RESOLVIDA: decisão D-23 em DECISIONS.md; ARCHITECTURE.md seção 8 e TECHNICAL.md T-06 alinhados: sem tabela `platform_admins` na v1, plataforma só por artisan, registrada em `security_events`.

## 7. Riscos

1. Isolamento entre lojas depende de contexto por transação; erro de implementação vaza dados. Mitigação: lote 1.2 feito antes de qualquer tabela de negócio e testes RLS-01 a RLS-10. Pontos abertos: o contexto da loja só é aberto após o login do lote 1.4; PgBouncer não foi testado; chamada HTTP dentro de `StoreContext::run` é convenção sem teste; RLS-10 e RLS-11 NOT_RUN.
2. Testes rodando como dono ou superusuário dão falsa segurança. Mitigação: suíte com `tecnocel_app` e RLS-04.
3. Compatibilidade dos pacotes com Laravel 13 e PHP 8.5 pode forçar recuo de versão. Mitigação: verificação no lote 1.1.
4. Pasta no OneDrive (acento, espaço, sincronização) pode degradar o Docker (D-18). Mitigação: volumes nomeados; reavaliar se houver lentidão.
5. CSP versus Alpine obriga a escrever uma instrução por atributo Alpine (T-12 DECIDIDO, EV-T12-CSP). Mitigação: seguir a regra desde o lote 1.4; itens não verificados no spike (wire:navigate, uploads, Tailwind compilado) reabrem a decisão se falharem.
6. Garantia e LGPD sem parecer jurídico. Mitigação: sistema guarda datas separadas e a decisão de cobertura é humana e auditada.
7. Custo e aprovação da Meta para o WhatsApp multiempresa incertos. Mitigação: gateway fake e pós-venda desligado por padrão.
8. Operador da plataforma pode redefinir credenciais do dono único. Mitigação: auditoria e aviso (risco residual aceito, THREAT_MODEL.md).
9. Escopo: o parecer levantou itens não pedidos (reabrir OS pronta, painel web da plataforma). Mitigação: ficam fora até decisão do dono (§3).

## 8. Lotes 1.1 a 1.4 (concluídos) e próximos lotes

Detalhe em [plan/PHASE_1.md](plan/PHASE_1.md). Lote 1.1 concluído em 2026-11-13 (EV-2026-11-13-01); 1.2a (EV-1.2a) e 1.2b (EV-1.2b) concluídos na mesma data; 1.3 concluído em 2026-11-14 (EV-L1.3-01); em andamento: 1.4. Pré-requisitos originais: o dono liga o Docker Desktop; a instalação de imagens e pacotes de desenvolvimento já está autorizada (D-10); nada de commit, push, deploy ou `git init` sem pedido.

Entregas esperadas do 1.1: projeto Laravel rodando em contêineres (app, web, db, node, worker, scheduler); papéis `tecnocel_owner`, `tecnocel_app` e `tecnocel_backup` criados na inicialização do banco; `.env.example` sem segredo; Pest, Larastan e Pint configurados; testes de arquitetura e de higiene (300 linhas, nome antigo, float, `.env`); `composer audit` e `npm audit`; README mínimo; evidência registrada em TEST_EVIDENCE.md.

## 9. Resumo de continuidade (para nova conversa)

O Tecnocel é um sistema comercial multiempresa para lojas de celular (venda e conserto), baseado em ideias do Reparo360. Todo o planejamento da Fase 0 está em `docs/` e as regras de trabalho em `AGENTS.md`. As decisões D-01 a D-24 e T-01 a T-12 estão fechadas. Os lotes 1.1 a 1.4 estão concluídos e enviados ao GitHub (commit 9584ac8); continuar no lote 1.5, conferindo antes se o Docker está ligado e lendo PLAN, TEST_PLAN e as decisões. Não repetir a análise da Fase 0.

## 10. Pendências do lote 1.3

- Comando de criação do 1º administrador da loja: lote 1.5.
- A migration de lojas de teste (seed_test_stores) deve rodar só no banco `tecnocel_test`.
- Evento `suspended_store_blocked` só no log em arquivo; `--operator` é texto livre sem autenticação própria; FK de `security_events` para `users` fica para o 1.4.
- Atualização do 1.4: a FK composta de `security_events` para `users` foi criada.

## 11. Lote 1.4 — autenticação (concluído)

- **Entregue:** `users` com `store_id`, e-mail único global, RLS e privilégios SELECT, INSERT e UPDATE sem DELETE; `app_private.find_login_by_email` (SECURITY DEFINER, `search_path` fixo, sem EXECUTE público, devolve só `user_id` e `store_id`); `security_events` com FK composta (store_id, user_id) e hashes HMAC (`subject_hash`, `ip_hash`) no lugar de e-mail e IP em claro.
- **Fortify** só com login, logout, TOTP e confirmação de senha; sem cadastro, e-mail ou passkeys (o pacote puxou laravel/passkeys, recursos desligados). Limites de 5 por minuto por usuário e 20 por minuto por IP; "lembrar-me" descartado; senha temporária força /senha/trocar e a troca derruba as outras sessões. Reuso de TOTP bloqueado pelo cache do Fortify.
- **Defeito corrigido:** Authenticate rodava antes de SetStoreContext; resolvido com `prependToPriorityList` em bootstrap/app.php, com teste de sessão real.
- **Cabeçalhos:** SecurityHeaders com CSP Report-Only e endpoint /csp-report. Telas do 1.4 em Blade com controllers; Livewire entra no 1.5.
- **Desvio documentado:** o papel `tecnocel_lookup` não foi criado; a função de login roda como `tecnocel_owner` com a política `lookup_read TO tecnocel_owner` em `users` (ver [database/07-papeis-rls-funcoes.md](database/07-papeis-rls-funcoes.md) e T-06).
- **Pendência técnica (investigar, não corrigida):** a suíte roda com `cache.default=database` e CSRF ativo porque o ambiente de teste não é "testing".
- **Pendências para o 1.5:** EnsureMfaForAdmins e cadastro forçado do TOTP, exibição única da senha temporária, invalidação de sessão por mudança de papel, senha recente em ações sensíveis, comando do 1º administrador, RLS-10 e RLS-11 (NOT_RUN).

## 12. Gate da Fase 1 (1.G, EV-GATE-1, 2026-11-14)

Resultado: G1-01 a G1-12 em PASS, sem crítico em FAIL ou BLOCKED. Rodado em ambiente isolado construído do zero (projeto tecnocel-gate, removido ao fim; o banco de demonstração não foi tocado). Saídas em docs/evidence/gate-1-*.txt.

| Gate | Estado | Observação |
| --- | --- | --- |
| G1-01 (C) RLS-01 a RLS-10 | PASS (RLS-10 parcial) | RLS-10 cobre rota e Livewire de clientes; download, relatório e fila NOT_RUN porque ainda não existem |
| G1-02 (C) IDOR em clientes | PASS | HTTP e Livewire |
| G1-03 (C) MFA forçado | PASS | testes e onboarding no navegador |
| G1-04 (C) matriz = código | PASS | PermissionsMatrixTest |
| G1-05 (C) audits | PASS | composer audit e npm audit sem vulnerabilidades |
| G1-06 arquitetura | PASS | |
| G1-07 higiene | PASS | |
| G1-08 telas 320 a 1920 px | PASS | Chromium, 43 testes |
| G1-09 (C) plataforma auditada | PASS | |
| G1-10 (C) banco sem porta | PASS | SCRAM-SHA-256, sem porta no host |
| G1-11 CSP | PASS | Report-Only, zero violações no navegador |
| G1-12 (C) gitleaks | PASS | diretório e histórico |

Pendências levadas para as próximas fases: RLS-10 (download, relatório, fila) e RLS-11 (Fase 6); regra de telefone único de clientes (decisão do dono; hoje só aviso); communication_consents (Fase 4); concorrência da guarda do último administrador e do primeiro salvamento de store_settings sem teste; pesquisa ILIKE sem teste de volume; só Chromium; setup.sh não testado; APP_VERSION a gerar por release (G-23b); seção 9 da matriz de permissões.

## 13. Fases 2 e 4 em andamento (2026-11-17)

Evidências em [TEST_EVIDENCE.md](TEST_EVIDENCE.md): EV-fix-worker, EV-L2.1-01, EV-4.2, EV-4.3 e EV-2.2. Saídas em docs/evidence/.

- **Correção do worker concluída:** worker e scheduler esperam o db saudável (service_healthy) e reiniciam; migrate só com o db saudável.
- **Fase 2:** 2.1 (abertura e listagem de OS, protocolo por loja) e 2.2 (motor de estados, histórico imutável, concorrência com 409) concluídos. Suíte reconferida em 547 passed, 2 skipped. A seguir: 2.3 em diante (orçamento, anexos, entrega).
- **Fase 4:** 4.2 (contas e templates por loja, token cifrado, FakeGateway e CloudApiGateway, envio real desligado) e 4.3 (webhook com assinatura, idempotência e limite de taxa) concluídos. A seguir: 4.4 em diante (follow-ups e envio).
- **Pendências:** telas e Action para configurar a conta WhatsApp da loja e o token; registro de tentativas negadas em security_events; limite de três funções SECURITY DEFINER atingido (nova função exige decisão); NOT_RUN: Meta real e webhook real da Meta.
