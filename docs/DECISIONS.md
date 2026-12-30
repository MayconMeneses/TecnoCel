# Registro de decisões (ADR curto) — Tecnocel

Registro de decisões do projeto. Cada entrada tem contexto, decisão, motivo, consequências e requisitos afetados (IDs de [REQUIREMENTS_TRACEABILITY.md](REQUIREMENTS_TRACEABILITY.md) e dos arquivos TRACE_*.md em docs/requirements/). Lacunas relacionadas: [GAPS_AND_QUESTIONS.md](requirements/GAPS_AND_QUESTIONS.md).

Convenções:

- **Status**: DECIDIDO (tomada pelo dono, vale como requisito), PROPOSTA (sugerida, aguarda o dono), SUBSTITUÍDA (trocada por outra, com referência).
- **Marcas de evidência**: CONFIRMADO, PROVÁVEL, DESCONHECIDO. Em D-01 a D-12 o fato central é a decisão do dono (CONFIRMADO pela mensagem de 2026-11-13); as consequências listadas são a leitura do analista (PROVÁVEL até validação técnica).
- Uma decisão aceita não é editada: se mudar, cria-se nova entrada e a antiga recebe SUBSTITUÍDA.
- Decisões D-xx são do dono (produto e negócio). Decisões T-xx são técnicas (arquitetura), registradas depois (ver final do arquivo).

## Índice

| ID | Tema | Status |
|---|---|---|
| D-01 | Multiempresa com dados isolados por loja | DECIDIDO |
| D-02 | Recusa de orçamento: botão único e devolução sem conserto | DECIDIDO |
| D-03 | Retorno em garantia sem custo ao cliente | DECIDIDO |
| D-04 | Faturamento por regime de caixa | DECIDIDO |
| D-05 | Aprovação de orçamento registrada por funcionário | DECIDIDO |
| D-06 | Senha ou padrão do aparelho nunca armazenado | DECIDIDO |
| D-07 | Um usuário, uma loja; administrador da plataforma sem dados de clientes | DECIDIDO |
| D-08 | RLS do PostgreSQL na v1 | DECIDIDO |
| D-09 | Pós-venda por WhatsApp previsto, com custo confirmado antes | DECIDIDO |
| D-10 | Desenvolvimento local em Docker | DECIDIDO |
| D-11 | Hospedagem fica para o final do projeto | DECIDIDO |
| D-12 | Nome do produto Tecnocel em configuração central | DECIDIDO |
| D-13 | Administração da plataforma por comandos artisan | DECIDIDO |
| D-14 | Recusa registra só ator e hora, em um clique | DECIDIDO |
| D-15 | Devolver sem conserto (defeito irreparável ou desistência) | DECIDIDO |
| D-16 | Voltar para conserto antes da entrega | DECIDIDO |
| D-17 | "A receber" nasce na entrega; garantia em linha própria | DECIDIDO |
| D-18 | Repositório na pasta atual; vendor e node_modules em volumes | DECIDIDO |
| D-19 | Permissões em matriz no código | DECIDIDO |
| D-20 | Dinheiro: NUMERIC(14,2) e classe Money em centavos | DECIDIDO |
| D-21 | Desfazer recusa = nova OS; sem taxa de diagnóstico; métodos de pagamento | DECIDIDO |
| D-22 | Pagamento só após orçamento aprovado | DECIDIDO |
| D-23 | Sem tabela platform_admins na v1; plataforma só por artisan | DECIDIDO |
| D-24 | Aviso de nova versão ao abrir o sistema | DECIDIDO |
| D-25 | Aviso de nova versão só com o botão "Atualizar agora", sem notas de versão | DECIDIDO |
| D-26 | Recuperação de MFA do administrador único por comando artisan do operador | DECIDIDO |
| D-27 | Sem segregação de funções: a mesma pessoa aprova, entrega e recebe, tudo auditado | DECIDIDO |
| D-28 | Técnico não registra peça usada na v1; o administrador lança peças e custos | DECIDIDO |
| D-29 | Catálogo de indicadores da Fase 5 aprovado, com as escolhas R-1 a R-6 | DECIDIDO |
| D-30 | Relatório por período sem intervalo máximo (resolve G-27) | DECIDIDO |
| D-31 | Aceite dos achados de imagens de terceiros e dos avisos baixos do ZAP (resolve G-28) | DECIDIDO |
| D-32 | Alerta de estorno ou ajuste a partir de R$ 500,00, configurável (resolve G-29) | DECIDIDO |
| D-33 | Aviso de versão com 300 pedidos por minuto por IP (resolve G-30) | DECIDIDO |
| D-34 | Hospedagem na VPS Hostinger existente, em tecnocel.mmsystem.tech | DECIDIDO |
| D-35 | Menu sempre visível, painel com o fluxo das OS, visual de bancada e modo claro e escuro | DECIDIDO |
| D-36 | Relatórios reorganizados, sol e lua no botão de tema e espaço para a logomarca | DECIDIDO |
| D-37 | Depois do login, sempre o painel | DECIDIDO |
| D-38 | Gráficos de lucro e gastos no relatório | DECIDIDO |
| D-39 | Abrir OS enxuta no celular e orçamento já na abertura | DECIDIDO |
| D-40 | Fotos da OS até 25 MB e 108 MP | DECIDIDO |
| D-41 | Retorno em garantia coberto sai com garantia nova (resolve G-25a) | DECIDIDO |
| D-42 | Despesas da loja e vendas avulsas de peças e acessórios, com lucro líquido (resolve G-31) | DECIDIDO |
| D-43 | Garantia legal de 90 dias a partir da retirada (resolve G-13) | DECIDIDO |
| D-44 | Política LGPD: papéis, incidente e guarda dos dados (resolve G-15 e G-16) | DECIDIDO |
| D-45 | Pós-venda só para OS consertada (resolve G-26) | DECIDIDO |
| D-46 | Eliminação automática dos dados vencidos (cumpre a D-44) | DECIDIDO |
| D-47 | Quadro das OS como tela padrão de Ordens de serviço | DECIDIDO |
| D-48 | Serviços realizados com peças; entregues só nos relatórios | DECIDIDO |
| D-49 | Detalhe da OS com o essencial no topo e o resto recolhido | DECIDIDO |
| D-50 | Venda de aparelho celular e estoque de peças, acessórios e aparelhos | DECIDIDO |
| D-53 | Leitura do código de barras pela câmera do celular (zxing-wasm) | DECIDIDO |
| D-55 | Auditoria: registro das alterações de cadastro e tela para o administrador | DECIDIDO |
| D-51 | Despesas fixas lançadas no vencimento, com reajuste anual | DECIDIDO |
| D-52 | Serviços realizados com uma linha por OS (cliente, aparelho e item) | DECIDIDO |
| D-54 | Excluir cliente: apagar sem histórico, anonimizar com OS | DECIDIDO |
| D-56 | Termo de garantia em PDF na venda de aparelho | DECIDIDO |
| D-57 | Logotipo da loja no termo de garantia | DECIDIDO |
| D-58 | Protocolo da OS por ano (001/26) | DECIDIDO |
| D-59 | Telas que se ajustam ao computador, tablet e celular (menu lateral) | DECIDIDO |
| D-60 | Marca d'água com o logotipo no termo de garantia | DECIDIDO |
| D-61 | Escolha de tipo, marca, modelo e armazenamento do aparelho | DECIDIDO |
| D-62 | Logo do sistema no termo, vendas no resumo do painel e barra só com a logo | DECIDIDO |
| D-63 | Painel com ações em cartões e menu com a tela atual em pílula | DECIDIDO |
| D-64 | Estilo de botão por função e nome completo no Bem-vindo | DECIDIDO |
| D-65 | Estilo do painel em todas as telas: cabeçalho com ícone e ícone em cada botão | DECIDIDO |
| D-66 | Aba Garantias, termo de garantia do conserto e valor da peça opcional no balcão | DECIDIDO |
| D-67 | Pagamentos: maquininha com taxas e parcelas, Pix com QR do valor e troco no dinheiro | IMPLEMENTADO |
| D-68 | Lembrete de fechamento do mês no painel | DECIDIDO |
| D-69 | Instalar o sistema pelo navegador (ícone na área de trabalho e janela própria) | DECIDIDO |
| D-70 | Senha de desbloqueio do aparelho guardada protegida (muda a D-06) | DECIDIDO |
| D-71 | Confirmação do dono: garantia, LGPD e guarda; fotos e senha criptografadas até o fim da garantia (muda a D-46 e a D-70) | IMPLEMENTADO |
| D-72 | Fiado (venda, carrinho e OS), aba Fiado com pesquisa, aviso aos 30 dias e de 15 em 15; câmera lê o IMEI | IMPLEMENTADO |
| D-75 | Carrinho guardado até finalizar ou desistir, com o botão "Desistir da venda" (muda o "Fora" da D-74) | IMPLEMENTADO |
| D-76 | Campo da senha de desbloqueio sempre na entrada da OS; escrever marca "cliente informou" (muda a D-70) | IMPLEMENTADO |
| D-77 | Entrega com dia e hora e aviso 60 minutos antes, com opção de som | IMPLEMENTADO |
| D-79 | Master único com escolha do sistema; o Tecnocel passa a ser administrado pelo Master (muda a D-07, D-13 e D-23) | DECIDIDO |
| D-80 | Cada loja é um cliente do Master; um banco com RLS mantido; cadastro da loja por chamada assinada | DECIDIDO |
| D-81 | Modo Suporte sem permissão prévia, no protocolo do Master; OS só leitura | DECIDIDO |
| D-82 | Financeiro, dados dos clientes e configurações fechados ao suporte até a loja liberar | DECIDIDO |
| D-83 | Equipe do Master com acesso por sistema e segundo passo obrigatório para o Tecnocel | DECIDIDO |
| D-84 | Mensalidade com valor por loja, cobrada pelo Mercado Pago do Master | DECIDIDO |
| D-85 | Regras do Modo Suporte no Tecnocel (fase 4) | DECIDIDO |
| D-86 | Teste grátis, atraso e bloqueio da loja do Tecnocel (fase 5) | DECIDIDO |
| D-87 | Logo da loja no primeiro acesso e em todo lugar onde há logo | DECIDIDO |
| D-88 | Valor da mensalidade no próprio cadastro da loja no Master | DECIDIDO |
| D-89 | Foto opcional nos itens do estoque | DECIDIDO |
| D-90 | Marca do Tecnocel nas telas de entrada e abertura ao entrar | DECIDIDO |
| D-91 | Um Tecnocel só para todos os clientes, no endereço atual | DECIDIDO |
| D-92 | Excluir usuário da loja | DECIDIDO |
| D-93 | Impressora direta no termo de garantia e sugestões de pesquisa em lista | DECIDIDO |
| D-94 | Todo administrador tem todas as funções da loja | DECIDIDO |
| D-95 | Excluir uma loja de vez, pelo Master | DECIDIDO |
| D-96 | Mesmo e-mail de login em mais de uma loja só com liberação do Master | DECIDIDO |
| D-97 | Código do aplicativo obrigatório no login do Master | DECIDIDO |
| D-98 | Até 4 fotos do aparelho recebido na abertura da OS | DECIDIDO |
| D-99 | Link para o cliente acompanhar a ordem de serviço | DECIDIDO |
| D-100 | Peça usada no conserto sai do estoque | DECIDIDO |
| D-101 | Comprovante de entrada com assinatura na tela | DECIDIDO |
| D-102 | Menu recolhido no celular, "Estoque" no menu e logo livre | DECIDIDO |
| D-103 | Abertura da marca também ao abrir o aplicativo instalado | DECIDIDO |
| D-104 | Etiqueta com QR Code para o aparelho, opcional | DECIDIDO |
| D-105 | OS com menos campos à vista e menos passos | DECIDIDO |
| D-106 | Site comercial, preço único e teste de 7 dias contado da criação do acesso | DECIDIDO |
| D-107 | Interessados do site: prazos e salvamento aos poucos (a parte da chave foi trocada pela D-111) | DECIDIDO |
| D-108 | Aviso no Telegram, loja criada à mão e primeira cobrança depois do teste (robô e tela trocados pela D-111) | DECIDIDO |
| D-109 | Link para o administrador criar a senha (ampliado pela D-111) | DECIDIDO |
| D-110 | Quem cancela com o mês pago usa até o fim do mês pago | DECIDIDO |
| D-111 | Pedido do site chega completo no robô próprio do Tecnocel; sai a tela de interessados | DECIDIDO |
| D-112 | Atlas visual da arquitetura como referência do desenvolvimento, refeito a cada commit | DECIDIDO |

## D-01 — Multiempresa com dados isolados por loja

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt mestre (§1, §2) descreve uma loja e deixa "novas unidades" para o futuro (§2.2). O dono quer vender o sistema a várias lojas.
- **Decisão:** Sistema único hospedado atende várias lojas; os dados de cada loja são isolados dos demais.
- **Motivo:** Modelo comercial do dono (produto vendido a várias lojas).
- **Consequências:** Entidade loja; store_id em toda linha operacional; autorização e consultas com escopo de loja; relatórios, numeração de OS, WhatsApp, anexos, jobs, logs e backups passam a considerar a loja; a loja é a controladora e o Tecnocel o operador na LGPD (enquadramento jurídico pendente). Subpontos em aberto: G-01c (WhatsApp por loja), G-01e (fuso e moeda).
- **Requisitos afetados:** REQ-002, REQ-M01 a REQ-M08, DB-M01 a DB-M06, SEC-M01 a SEC-M07, FIN-M01, FIN-M02, OS-M01, QA-M01 a QA-M03. Lacunas: G-01, G-10.

## D-02 — Recusa de orçamento: botão único e devolução sem conserto

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt (§13) manda registrar recusas, mas não define o destino da OS (G-02b: Cancelado ou Pronto para retirada).
- **Decisão:** Na tela do orçamento aparece só o botão "Recusar". Ao clicar, o sistema registra automaticamente que o aparelho NÃO ficou para conserto e leva a OS ao estado de devolução (pronto para retirada sem conserto), sem passos extras.
- **Motivo:** Fluxo mais curto para o funcionário e destino único e previsível da OS.
- **Consequências:** Uma única operação transacional: registra a recusa na versão do orçamento, marca a OS como "sem conserto" e muda o status para Pronto para retirada (os 8 status do §12 permanecem; "sem conserto" é marca, não status novo; PROVÁVEL). Sem campos obrigatórios extras; quem recusou e quando são gravados pelo sistema. Valor cobrado zero; recusa não é faturamento (FIN-010); sem garantia, pois nada foi consertado. A entrega registra devolução sem conserto. Pontos em aberto: se o cliente pode voltar atrás depois (G-21); se a loja cobra o diagnóstico (G-22).
- **Requisitos afetados:** OS-008 a OS-010, OS-014, FIN-010, REQ-001; derivados OS-D01 a OS-D03, FIN-D07. Lacuna: G-02.

## D-03 — Retorno em garantia sem custo ao cliente

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt (§15, §40.12) pede retornos vinculados à OS original, sem dizer quem paga (G-02c).
- **Decisão:** Se o defeito reclamado é sobre o que foi consertado e está no prazo da garantia, a loja conserta de graça: nova OS vinculada à original, valor ao cliente zero, custos registrados como custo de garantia da loja. Defeito sem relação com o serviço feito = OS normal paga.
- **Motivo:** Regra comercial do dono e coerência com a garantia do serviço.
- **Consequências:** A OS original entregue permanece imutável. A nova OS tem tipo "garantia", não aceita cobrança nem pagamento e guarda a classificação (relacionado ou não, dentro do prazo ou não) com justificativa e responsável. O prazo vem do parâmetro jurídico de [WARRANTY_RULES.md](WARRANTY_RULES.md), ainda pendente de parecer; até lá a decisão é humana e registrada. O custo de garantia aparece à parte e reduz o resultado bruto ([FINANCIAL_RULES.md](FINANCIAL_RULES.md)).
- **Requisitos afetados:** OS-016 a OS-018, OS-021, QA-011, QA-012, FIN-001, FIN-003, REQ-030; derivados OS-D04, OS-D05, FIN-D05, FIN-D06. Lacunas: G-02, G-13.

## D-04 — Faturamento por regime de caixa

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt (§14.2) fala em "regra documentada" de faturamento sem defini-la (G-07).
- **Decisão:** Faturamento = valor efetivamente RECEBIDO (regime de caixa), pela data de cada pagamento; estorno abate na data do estorno. "A receber" (cobrado e ainda não pago) aparece separado. Dinheiro sempre sem ponto flutuante.
- **Motivo:** Reflete o dinheiro que entrou e evita reescrever meses passados.
- **Consequências:** Cada indicador tem uma data de evento própria; meses fechados não mudam por estorno posterior. Pagamentos e estornos são lançamentos imutáveis. Valores em NUMERIC no banco e inteiros em centavos (ou biblioteca decimal) no PHP; teste automatizado barra float em dinheiro. Detalhes em [FINANCIAL_RULES.md](FINANCIAL_RULES.md). Pontos em aberto: G-19 (quando o valor cobrado nasce), G-20 (métodos de pagamento).
- **Requisitos afetados:** FIN-001 a FIN-009, FIN-012, DB-006, DB-007, REQ-029 a REQ-031; derivados FIN-D01 a FIN-D04, FIN-D08. Lacunas: G-06, G-07, G-09.

## D-05 — Aprovação de orçamento registrada por funcionário

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt não diz quem aprova nem por qual canal (G-03).
- **Decisão:** Um funcionário registra a aprovação com canal (presencial, telefone ou WhatsApp), quem aprovou e a versão aprovada. O técnico não aprova. Na v1 o cliente não aprova sozinho por link ou portal.
- **Motivo:** Menor escopo e menor risco de fraude; evita depender de resposta recebida pelo WhatsApp.
- **Consequências:** Campos obrigatórios na aprovação: canal, nome de quem aprovou (cliente ou terceiro autorizado), funcionário que registrou, data/hora e versão. A permissão de aprovar não fica com o perfil Técnico. Sem códigos de verificação nem portal do cliente na v1.
- **Requisitos afetados:** OS-012, OS-013, OS-015, QA-007, REQ-019, REQ-022, SEC-026. Lacuna: G-03.

## D-06 — Senha ou padrão do aparelho nunca armazenado

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt (§10, §11) proíbe guardar senha; o técnico precisa testar o aparelho (G-04).
- **Decisão:** O sistema nunca armazena senha nem padrão; registra apenas que o cliente desbloqueou ou informou.
- **Motivo:** Reduz o risco de vazamento e atende o princípio da necessidade da LGPD.
- **Consequências:** Sem campo de senha, nem temporário nem criptografado. Um indicador (informou/desbloqueou) na OS. Teste que falha se surgir coluna ou campo com esse fim.
- **Requisitos afetados:** OS-001, OS-003, SEC-009, SEC-028. Lacuna: G-04.

## D-07 — Um usuário, uma loja; administrador da plataforma sem dados de clientes

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** Com D-01, faltava definir o vínculo usuário-loja e o papel de quem opera a plataforma (G-01a, G-01b).
- **Decisão:** Na v1 cada usuário pertence a uma única loja. O administrador da plataforma apenas cria, suspende e reativa lojas, sem acesso a dados de clientes.
- **Motivo:** Simplicidade e menor exposição de dados pessoais.
- **Consequências:** E-mail de login único globalmente (PROVÁVEL, a confirmar na arquitetura); sem seletor de loja. O painel da plataforma não lê OS, clientes, financeiro nem anexos. Suporte a dados de uma loja passa pelo administrador da própria loja. O operador da plataforma exige MFA e auditoria (SEC-M04). A recuperação de MFA de administrador de loja não pode depender do operador (ponto aberto em G-05). Cobrança e planos continuam fora do escopo.
- **Requisitos afetados:** REQ-M03, REQ-M04, SEC-003, SEC-M01, SEC-M04, DB-M05. Lacunas: G-01a, G-01b, G-05, G-10.

## D-08 — RLS do PostgreSQL na v1

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt (§23) manda avaliar RLS; com D-01 ela protege contra vazamento entre lojas (G-08).
- **Decisão:** RLS entra já na v1, como defesa adicional às Policies do Laravel.
- **Motivo:** Segunda barreira caso uma Policy ou consulta falhe.
- **Consequências:** Papel da aplicação sem BYPASSRLS e sem ser dono das tabelas; FORCE ROW LEVEL SECURITY; contexto da loja definido por transação (requisições, jobs, webhooks); política que nega quando não há contexto. Papéis separados para migração e backup. Testes dedicados (QA-M02). As Policies seguem como controle principal.
- **Requisitos afetados:** SEC-017 a SEC-019, SEC-M01, DB-M01, DB-M03, QA-M01, QA-M02. Lacuna: G-08.

## D-09 — Pós-venda por WhatsApp previsto, com custo confirmado antes

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt (§17.1) prevê pós-venda 7 dias após a entrega; custo e regras da Meta estavam por verificar (G-14).
- **Decisão:** O pós-venda por WhatsApp está previsto; o custo é confirmado antes de ativar.
- **Motivo:** Evitar custo inesperado com mensagens iniciadas pela empresa.
- **Consequências:** O recurso só é ligado depois da confirmação de custo (PROVÁVEL: desligado por padrão até lá). A pesquisa de preços e regras da Meta está em [WHATSAPP_INTEGRATION.md](WHATSAPP_INTEGRATION.md). Consentimento e opt-out continuam obrigatórios.
- **Requisitos afetados:** REQ-032 a REQ-037, REQ-M05, OS-022, SEC-030, SEC-M02, SEC-M06. Lacunas: G-01c, G-14.

## D-10 — Desenvolvimento local em Docker

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O ambiente de desenvolvimento ainda não estava definido ([evidence/ENV_CHECK.md](evidence/ENV_CHECK.md)).
- **Decisão:** O desenvolvimento local usa Docker; o dono liga o Docker Desktop. As instalações necessárias estão autorizadas.
- **Motivo:** Ambiente reproduzível, com PHP e PostgreSQL nas versões do projeto.
- **Consequências:** Imagens e compose ficam para a arquitetura (T-03). A autorização cobre instalar o necessário no ambiente de desenvolvimento; não cobre produção nem publicação. Nenhum segredo real em imagens ou compose.
- **Requisitos afetados:** REQ-009, REQ-011, REQ-048, SEC-016, SEC-023, SEC-031.

## D-11 — Hospedagem fica para o final do projeto

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** O prompt (§24, §25) pede avaliar Hostinger e alternativas na Fase 0.
- **Decisão:** A escolha de hospedagem (Hostinger e alternativas) fica para o final do projeto; não pesquisar agora.
- **Motivo:** O dono prioriza o produto; a hospedagem depende do que for construído.
- **Consequências:** Os documentos de hospedagem existentes ficam como estão e não são atualizados agora. Itens de VPS, backup e custo ficam pendentes sem bloquear F1 a F5. Nenhuma decisão de arquitetura pode depender de um provedor específico.
- **Requisitos afetados:** REQ-040, REQ-041, SEC-020, SEC-021, SEC-M07, DB-M06. Lacuna: G-18(d).

## D-12 — Nome do produto Tecnocel em configuração central

- **Status / data:** DECIDIDO, 2026-11-13.
- **Contexto:** Nome e marca aparecem em views, e-mails, templates e documentos (G-11).
- **Decisão:** O produto se chama Tecnocel, centralizado em configuração.
- **Motivo:** Trocar o nome em um só lugar e evitar texto espalhado.
- **Consequências:** Os textos leem o nome da configuração; dados de cada loja vêm das configurações da loja. O nome antigo é proibido no repositório, verificável por comando.
- **Requisitos afetados:** REQ-M07, DB-M04. Lacuna: G-11.

## D-13 — Administração da plataforma por comandos artisan

- **Status / data:** DECIDIDO, 2026-11-13 (coordenador, autorizado pelo dono). Concretiza D-07.
- **Contexto:** D-07 criou o operador da plataforma sem definir a interface (pergunta do parecer de arquitetura).
- **Decisão:** Na v1 a administração é feita só por comandos artisan: criar, suspender e reativar loja, e criar o primeiro administrador da loja. A senha temporária aparece uma única vez na saída do comando; a troca de senha e o cadastro de MFA são obrigatórios no primeiro acesso. Sem painel web da plataforma.
- **Motivo:** Menor superfície de ataque e menor escopo (§3 do prompt); cumpre D-07 sem tela nova.
- **Alternativas descartadas:** painel web com guard e cookie separados (mais código e mais risco; reavaliar se o dono pedir); envio da senha por e-mail (não há e-mail transacional no escopo).
- **Consequências:** Comandos exigem acesso ao servidor e geram evento de auditoria (security_events). Perda de MFA do dono único exige procedimento documentado com o operador, auditado (risco de tomada de conta, PROVÁVEL). Lacuna G-05 segue parcial.
- **Requisitos afetados:** REQ-M03, REQ-M04, SEC-M04; derivado OS-D06.

## D-14 — Recusa registra só ator e hora, em um clique

- **Status / data:** DECIDIDO, 2026-11-13. Refina D-02.
- **Decisão:** O botão "Recusar" grava apenas quem recusou e quando, sem canal, sem justificativa e sem confirmação extra. A causa se lê da versão do orçamento (situação recusada) e do evento.
- **Motivo:** Pedido do dono de fluxo curto; o canal só importa na aprovação (D-05).
- **Alternativas descartadas:** registrar o canal da recusa (passo extra); exigir motivo (contraria "um clique").
- **Consequências:** Evento de recusa com ator e hora do servidor; recusa vai a Pronto para retirada com outcome = not_repaired (T-08).
- **Requisitos afetados:** OS-014; derivado OS-D07. Lacuna: G-02.

## D-15 — Devolver sem conserto (defeito irreparável ou desistência)

- **Status / data:** DECIDIDO, 2026-11-13.
- **Decisão:** Existe a ação "Devolver sem conserto" a partir de Em diagnóstico, Aguardando peça ou Em conserto, levando a OS a Pronto para retirada com outcome = not_repaired. Motivo obrigatório.
- **Motivo:** Cobrir o caso em que o aparelho não tem conserto ou o cliente desiste depois da aprovação, sem usar Cancelado como atalho.
- **Alternativas descartadas:** Cancelar a partir de Aguardando aprovação ou depois (o aparelho está na loja; contornaria D-02); novo status "Sem conserto" (quebra os 8 status do §12).
- **Consequências:** Valor cobrado zero, sem garantia, custos já lançados permanecem como custo direto. Pagamento confirmado na OS bloqueia a transição até o estorno (PROPOSTA).
- **Requisitos afetados:** OS-008, OS-009; derivados OS-D08, FIN-D09.

## D-16 — Voltar para conserto antes da entrega

- **Status / data:** DECIDIDO, 2026-11-13.
- **Decisão:** De Pronto para retirada com outcome = repaired, a OS pode voltar a Em conserto antes da entrega, com motivo obrigatório (por exemplo, falha no teste final).
- **Alternativas descartadas:** abrir nova OS (duplicaria o aparelho em duas OS abertas, contra o §11); proibir a volta.
- **Consequências:** A data de conclusão é regravada na nova conclusão; o histórico guarda a volta. O valor cobrado só se fixa na entrega (D-17), então não há reversão financeira.
- **Requisitos afetados:** OS-009, OS-010; derivado OS-D09.

## D-17 — "A receber" nasce na entrega; garantia em linha própria

- **Status / data:** DECIDIDO, 2026-11-13. Fecha G-19; refina D-04.
- **Decisão:** O valor cobrado se fixa na entrega do aparelho, e é aí que nasce o "a receber". O resultado bruto mostra o custo de garantia em linha própria.
- **Alternativas descartadas:** fixar ao ir a Pronto para retirada (proposta anterior em FINANCIAL_RULES.md; permitiria divergência se a OS voltar a conserto, D-16).
- **Consequências:** Entre a aprovação e a entrega só existe valor aprovado e sinal; o sinal conta como faturamento no mês do pagamento (D-04). Entrega com saldo é permitida (OS-006).
- **Requisitos afetados:** FIN-001, FIN-005; derivados FIN-D10 a FIN-D12.

## D-18 — Repositório na pasta atual; vendor e node_modules em volumes

- **Status / data:** DECIDIDO, 2026-11-13.
- **Decisão:** O repositório permanece em "Loja de celular" (OneDrive). vendor e node_modules ficam em volumes nomeados do Docker; reavaliar mover para C:\dev ou WSL2 se houver lentidão ou corrupção.
- **Alternativas descartadas:** mover já para fora do OneDrive (recomendação do parecer, adiada pelo dono).
- **Consequências:** Risco PROVÁVEL de lentidão do bind mount e de conflito de sincronização do OneDrive; .gitignore e pasta de armazenamento fora da sincronização. Nenhum segredo na pasta sincronizada.
- **Requisitos afetados:** REQ-009, REQ-011 (ver T-03).

## D-19 — Permissões em matriz no código

- **Status / data:** DECIDIDO, 2026-11-13.
- **Decisão:** Enums Role e Permission com o mapa papel para permissões em código, e tabela user_roles(user_id, role) para acúmulo de funções (permissão efetiva = união). Sem tabelas roles e permissions.
- **Motivo e desvio:** Os 3 perfis são fixos (G-18a). Desvio documentado do §19 do prompt, que lista roles/permissions.
- **Alternativas descartadas:** spatie/laravel-permission com teams (ver T-07).
- **Requisitos afetados:** REQ-022, SEC-003 a SEC-006. Lacunas: G-05, G-17, G-18.

## D-20 — Dinheiro: NUMERIC(14,2) e Money em centavos

- **Status / data:** DECIDIDO, 2026-11-13. Fecha G-06; ajusta o NUMERIC(12,2) de FINANCIAL_RULES.md.
- **Decisão:** NUMERIC(14,2) no banco; classe Money própria em centavos inteiros no PHP; float proibido em código de dinheiro, verificado por teste. Detalhes em T-01.
- **Requisitos afetados:** FIN-007, DB-006; derivado FIN-D13.

## D-21 — Desfazer recusa = nova OS; sem taxa de diagnóstico; métodos de pagamento

- **Status / data:** DECIDIDO, 2026-11-13. Fecha G-20, G-21 e G-22.
- **Decisão:** Cliente que muda de ideia depois de recusar gera nova OS. Não há taxa de diagnóstico na v1. Métodos de pagamento: dinheiro, Pix, cartão de débito e cartão de crédito.
- **Consequências:** Nenhum fornecedor de maquininha, taxa ou conciliação é considerado. Taxa de diagnóstico, se a loja quiser, entra como novo requisito.
- **Requisitos afetados:** FIN-008; derivados OS-D10, FIN-D14, FIN-D15.

## D-22 — Pagamento só após orçamento aprovado

- **Status / data:** DECIDIDO, 2026-11-13. Fecha parte de G-19.
- **Decisão:** Só se aceita pagamento depois de existir versão aprovada do orçamento. O sinal depois da aprovação é um pagamento parcial comum. Antes da aprovação, não.
- **Alternativas descartadas:** sinal antes da aprovação (reabre a questão do valor sem versão aprovada).
- **Requisitos afetados:** FIN-008, FIN-012; derivado FIN-D16.

## D-23 — Sem tabela platform_admins na v1

- **Status / data:** DECIDIDO, 2026-11-13 (coordenador). Fecha a inconsistência entre D-13 e a menção a tabela própria.
- **Decisão:** Na v1 não existe a tabela platform_admins. A administração da plataforma é feita só por comandos artisan executados por quem tem acesso ao servidor (D-13), e cada comando é registrado em security_events. Painel web da plataforma fica fora do escopo até pedido do dono.
- **Motivo:** Sem conta de plataforma no banco, não há credencial a roubar nem tela a proteger; o controle é o acesso ao servidor (menor superfície, §3 do prompt).
- **Consequências:** ARCHITECTURE.md seção 8 e T-06 alinhados; DATABASE_SCHEMA.md permanece sem a tabela. Reavaliar se o dono pedir painel.

## D-24 — Aviso de nova versão ao abrir o sistema

- **Status / data:** DECIDIDO, 2026-11-14 (pedido do dono, interpretação do coordenador). Pedido literal: "quero que sempre que sair uma atualização ele apareça a opção de atualizar para o usuário assim que abrir o sistema."
- **Contexto:** o Tecnocel é um sistema web único hospedado (D-01); a atualização é feita por implantação no servidor e o usuário não instala nada. Quem está com a aba aberta continua rodando o código antigo no navegador até recarregar.
- **Decisão:** quando uma nova versão é publicada, quem abre o sistema, ou está com a aba aberta numa versão antiga, vê um aviso discreto "Nova versão do Tecnocel disponível" com o botão "Atualizar agora", que recarrega a página com a versão nova. O aviso não aparece a quem já está na versão atual. Se houver formulário com alteração não salva, o botão pede confirmação antes de recarregar. A checagem da versão não exige login e não expõe nada além do número da versão. A versão vem de uma configuração central gerada na implantação (por exemplo APP_VERSION ou tag de release), nunca digitada pelo usuário. Ver [ARCHITECTURE.md](ARCHITECTURE.md) seção 12a.
- **Motivo:** evitar que o usuário trabalhe com telas antigas incompatíveis com o servidor, sem obrigar instalação nem recarga cega que perca dados.
- **Alternativas consideradas:** atualização automática sem clique (descartada: perde formulário em edição); instalador ou PWA com service worker (fora do escopo, REQ-018 não pedido); notas longas de versão (fora do escopo; uma linha opcional "o que mudou" por versão fica em aberto, G-23).
- **Consequências:** o script do aviso depende da estratégia de CSP e do Alpine (T-12); a implantação precisa gerar e publicar a versão (G-23); o endpoint de versão entra na revisão de segurança (SECURITY_BASELINE.md seção 7a). Encaixe no lote 1.6a.
- **Requisitos afetados:** REQ-D01 a REQ-D05 (DERIVADO: decisão D-24); QA-D01 a QA-D06; REQ-015 e REQ-016 (layout e celular); T-12.

## D-25 — Aviso de nova versão sem notas de versão

- **Status / data:** DECIDIDO, 2026-11-14 (dono). Resolve G-23(a).
- **Contexto:** a D-24 deixou em aberto se o aviso teria uma linha "o que mudou".
- **Decisão:** o aviso de nova versão mostra só o botão "Atualizar agora", sem notas de versão e sem texto de novidades.
- **Motivo:** aviso mínimo, sem conteúdo a redigir, revisar e proteger a cada release.
- **Alternativas consideradas:** linha opcional "o que mudou" por versão (descartada pelo dono).
- **Consequências:** nenhuma tabela, campo ou endpoint de notas; o endpoint de versão continua devolvendo só o número. Fica aberto apenas o G-23(b), geração da versão na implantação.
- **Requisitos afetados:** REQ-D01 a REQ-D05 (DERIVADO: decisão D-25, sem notas); QA-D01 a QA-D06.

## D-26 — Recuperação de MFA do administrador único

- **Status / data:** DECIDIDO, 2026-11-14 (dono). Complementa D-13 e fecha o item "dono único sem MFA" do G-05.
- **Contexto:** quando o único administrador de uma loja perde o dispositivo do MFA, nenhum outro administrador pode redefini-lo.
- **Decisão:** o operador da plataforma redefine o MFA desse usuário por comando artisan no servidor (por exemplo `platform:user-reset-mfa`, com `--operator`), que grava o evento em `security_events`. No próximo acesso o usuário cadastra um novo TOTP. Sem tela web, sem backdoor e sem desativar a exigência de MFA.
- **Motivo:** o controle é o acesso ao servidor (D-13, D-23), sem nova credencial nem superfície de ataque.
- **Alternativas consideradas:** painel web da plataforma (fora do escopo, D-23); permitir loja sem MFA (descartado).
- **Consequências:** comando novo e testes (comando auditado, MFA zerado, sessões do usuário invalidadas, novo cadastro de TOTP exigido). Implementação no lote 1.6c (ver [plan/PHASE_1.md](plan/PHASE_1.md)). O risco residual de tomada de conta por quem controla o servidor segue em THREAT_MODEL.md.
- **Requisitos afetados:** SEC-D04 e SEC-D12 (DERIVADO: decisão D-26); SEC-M04; OS-D06.

## D-27 — Sem segregação de funções entre aprovar, entregar e receber

- **Status / data:** DECIDIDO, 2026-11-14 (dono). Resolve G-05 (segregação).
- **Contexto:** a loja pequena costuma ter uma pessoa só no balcão; exigir pessoas diferentes travaria a operação.
- **Decisão:** a mesma pessoa pode aprovar o orçamento, entregar o aparelho e registrar o pagamento. Cada ação grava o autor em `service_order_events` (e em `security_events` quando sensível), sem bloqueio por acúmulo.
- **Motivo:** operação de balcão real; o controle é a trilha de auditoria e não a separação de pessoas.
- **Alternativas consideradas:** exigir segunda pessoa para aprovar, entregar ou receber (descartada).
- **Consequências:** nenhuma regra de impedimento nas Policies; a auditoria deve sempre registrar o autor de cada ação. Não muda D-22 (pagamento só após orçamento aprovado) nem D-17.
- **Requisitos afetados:** SEC-D13 (DERIVADO: decisão D-27); OS-D06; PERMISSIONS_MATRIX seção 9.

## D-28 — Peça usada registrada só pelo administrador na v1

- **Status / data:** DECIDIDO, 2026-11-18 (dono). Resolve G-24.
- **Contexto:** a matriz dá ao técnico `parts.record_usage` sem ver nem digitar valores, mas a peça usada é linha de `service_order_costs`, com valor obrigatório.
- **Decisão:** na v1 o técnico não registra peça usada. O administrador lança peças e demais custos no livro de custos da OS (`cost.record`), com o valor.
- **Motivo:** opção mais simples; não cria tabela nova nem exceção à coluna de valor obrigatória.
- **Alternativas consideradas:** registro próprio de peça usada sem valor, em tabela nova; valor opcional só na linha do técnico, com anulação e relançamento pelo administrador (descartadas na v1).
- **Consequências:** `parts.record_usage` continua no enum e na matriz, sem tela nem Action na v1. O técnico informa a peça ao administrador fora do sistema ou no diagnóstico.
- **Requisitos afetados:** OS-005, FIN-003; PERMISSIONS_MATRIX (parts.record_usage).

## D-29 — Catálogo de indicadores aprovado

- **Status / data:** DECIDIDO, 2026-11-19 (dono). Resolve G-09.
- **Contexto:** o §16 pede relatórios mensais, anuais e por período pela data real do evento, sem dizer a fonte nem a fórmula de cada indicador.
- **Decisão:** vale o catálogo de [REPORTS_CATALOG.md](REPORTS_CATALOG.md) (14 indicadores e as regras gerais), com as recomendações aceitas: R-1 mostrar "OS abertas no período" e "OS em andamento no fim do período"; R-2 a OS que volta para conserto conta na primeira conclusão; R-3 cliente atendido é quem trouxe aparelho no período; R-4 pendências incluem a contagem de OS paradas (aguardando aprovação ou peça), sem valores; R-5 serviços agrupados ignorando maiúsculas e espaços; R-6 exportação em CSV, sem PDF na v1.
- **Motivo:** cada indicador usa uma data que não é reescrita depois, então um mês fechado não muda.
- **Alternativas consideradas:** contar a última conclusão (mudaria meses fechados); clientes pela entrega; PDF na v1 (descartadas).
- **Consequências:** os lotes 5.2 a 5.4 implementam exatamente este catálogo; indicador novo exige nova decisão.
- **Requisitos afetados:** REQ-029, REQ-030, REQ-031, FIN-006, FIN-D04.

## D-30 — Relatório por período sem intervalo máximo

- **Status / data:** DECIDIDO, 2026-11-19 (dono). Resolve G-27.
- **Contexto:** o THREAT_MODEL (TM-16) previa um período máximo nos relatórios; o catálogo (D-29) não define limite.
- **Decisão:** o relatório por período continua aceitando qualquer intervalo de datas válidas (opção A do G-27).
- **Motivo:** as consultas somam só os lançamentos da própria loja, com índices que começam por store_id; o custo cresce com os dados da loja, não com o tamanho do intervalo. A exportação já tem limite de 20 por minuto.
- **Alternativas consideradas:** limitar a um número de dias (por exemplo 366) e usar o relatório anual para mais (descartada por ora).
- **Consequências:** rever se a medição com dados reais (lote 6.6 em diante) mostrar relatório lento.
- **Requisitos afetados:** REQ-029; THREAT_MODEL TM-16.

## D-31 — Aceite dos achados de imagens de terceiros e dos avisos baixos do ZAP

- **Status / data:** DECIDIDO, 2026-11-19 (dono). Resolve G-28.
- **Contexto:** o Trivy e o ZAP do lote 6.2 deixaram itens que não dependem do código do Tecnocel.
- **Decisão:** aceitar, como risco conhecido: (a) as falhas da biblioteca padrão do Go no `gosu` da imagem oficial do PostgreSQL (26 altas e 1 crítica); (b) as falhas do `brace-expansion` no npm da imagem do Node (6 altas); (c) os avisos baixos do ZAP sobre `report-uri` obsoleto e `XSRF-TOKEN` sem HttpOnly.
- **Motivo:** o gosu só troca o usuário na partida do contêiner, sem TLS nem rede (PROVÁVEL que as falhas não sejam alcançáveis); o npm da imagem do Node é ferramenta de build, fora de produção; `report-uri` segue necessário para o Firefox e o `XSRF-TOKEN` leva só o token anti-CSRF.
- **Alternativas consideradas:** trocar o PostgreSQL pela imagem Alpine (sem gosu), que mudaria a biblioteca de ordenação de texto do volume existente; trocar `report-uri` por `report-to` (o Firefox deixaria de relatar). Descartadas por ora.
- **Consequências:** rever a cada atualização das imagens (Trivy de novo) e na escolha da hospedagem (6.6), onde o banco de produção pode nem usar esta imagem. Achado novo continua bloqueando o G6-11.
- **Requisitos afetados:** SEC-024, SEC-025, QA-038; THREAT_MODEL TM-06 e TM-17; gate G6-11.

## D-32 — Alerta de estorno ou ajuste alto

- **Status / data:** DECIDIDO, 2026-11-19 (dono, "siga a recomendação"). Resolve G-29.
- **Decisão:** opção (a): valor fixo e configurável. Estorno, abatimento ou acréscimo a partir de R$ 500,00 (o exemplo da recomendação) gera um alerta por usuário na janela de 15 minutos. O valor fica em `SECURITY_ALERT_MONEY_LIMIT_CENTS` (padrão 50000; 0 desliga) e vale para todas as lojas.
- **Motivo:** um valor fixo é simples de entender e de conferir; o percentual exigiria regra por OS.
- **Alternativas consideradas:** percentual do valor cobrado; não alertar. Valor diferente por loja fica para quando houver pedido de uma loja.
- **Consequências:** `RaiseMoneyAlerts` (domínio Finance) roda no mesmo job dos outros alertas; MoneyAlertsTest.
- **Requisitos afetados:** SEC-027; SECURITY_BASELINE seção 8.

## D-33 — Limite do aviso de versão

- **Status / data:** DECIDIDO, 2026-11-19 (dono, "siga a recomendação"). Resolve G-30.
- **Decisão:** o `/versao` aceita 300 pedidos por minuto por IP (era 60, D-24), configurável em `TECNOCEL_VERSION_RATE_PER_MINUTE`. Na hospedagem, antes de valer para as lojas, conferir que o PHP enxerga o IP real de cada cliente (TrustProxies e X-Forwarded-For, DEPLOYMENT.md seção 7).
- **Motivo:** o endpoint devolve só o número da versão, sem sessão e com cache de 30 s; com 60, uma loja com vários computadores atrás do mesmo IP perdia o aviso em horário de movimento.
- **Consequências:** VersionEndpointTest confere o padrão de 300; o ambiente de navegador segue com 600.
- **Requisitos afetados:** REQ-D01 a REQ-D05 (D-24, D-25).

## D-34 — Hospedagem na VPS Hostinger que o dono já tem, em tecnocel.mmsystem.tech

- **Status / data:** DECIDIDO, 2026-11-19 (dono: "acessar a Hostinger e criar o link específico usando minha conta e domínio"). Encaminha D-11 e o lote 6.6.
- **Decisão:** usar a VPS Hostinger KVM 2 já contratada (Ubuntu 26.04, IP IP da VPS) e o domínio mmsystem.tech. Endereço do sistema: `tecnocel.mmsystem.tech` (registro DNS A criado em 2026-11-19, TTL 300; confere no DNS da Hostinger e no 1.1.1.1).
- **Estado em 2026-11-19:** homologação instalada em `/opt/tecnocel` e publicada em https://tecnocel.mmsystem.tech pelo Caddy, com certificado Let's Encrypt (EV-6.6).
- **Cuidados:** a mesma VPS serve o site comercial (mmsystem.tech), pubx e comandiva. A instalação do Tecnocel não pode mexer nesses serviços: rede própria do compose, banco sem porta publicada, sem trocar a configuração do Caddy fora do bloco do nome novo. A VPS vence em 09/12/2026: renovar antes de colocar loja em uso.
- **Falta (lote 6.6, com o dono):** acesso SSH, instalação pela DEPLOYMENT.md, bloco do Caddy com HTTPS para o nome novo, IP real do cliente (D-33), backup fora do servidor, smoke test (G6-10).
- **Requisitos afetados:** REQ-040, REQ-041, SEC-020; G6-10.

## D-35 — Menu sempre visível, painel com o fluxo das OS, visual de bancada e modo claro e escuro

- **Status / data:** DECIDIDO, 2026-11-19 (dono: "as outras opções somem ao escolher uma", "na tela principal as informações de todo o fluxo com o dashboard", "botões com mais vida, mais profissional e futurista", "sem cara de IA", "modo claro e escuro").
- **Decisão:** (1) o menu fica sempre visível em todas as larguras, sem o botão "Menu" (o REQ-015 pede interface responsiva; recolher era escolha de implementação); Relatórios entra no menu de quem pode. (2) O painel mostra ações rápidas, as seis etapas abertas do fluxo com a contagem e link para a lista já filtrada, a fila sem técnico para quem atribui e, só para quem vê relatórios, o resumo do mês (recebidos, concluídos, entregues, faturamento e a receber). (3) Visual pela skill sem-cara-de-ia, identidade "instrumento de bancada: preciso, rápido de ler, confiável": tokens com papéis, uma marca (azul), um sinal (ciano, só a linha da barra e o ponto da marca), cor de etapa com significado (trabalho, espera, pronto), três raios, botões sólidos com resposta curta, sem gradiente nem brilho espalhado. (4) Modo claro e escuro: segue o sistema; o botão da barra alterna e grava o cookie `tema` (só "claro" ou "escuro"), lido pelo servidor para a página já chegar no tema certo, sem script inline.
- **Consequências:** PanelController e SummarizeOpenOrders; filtros da lista de OS no endereço; tema.js; testes PanelTest, ThemeTest, tema.spec.js (contraste AA medido nos dois temas) e visual.spec.js (capturas).
- **Requisitos afetados:** REQ-015, REQ-016; QA-D (acessibilidade).

## D-36 — Relatórios reorganizados, sol e lua no botão de tema e espaço para a logomarca

- **Status / data:** DECIDIDO, 2026-11-19 (dono: relatórios "muito desorganizados", "deixe isso de uma forma mais profissional, organizada"; "em vez de colocar escrito, um símbolo de um sol e de uma lua"; "um local para adicionar uma logomarca embaixo do nome da empresa").
- **Decisão:** (1) a tela de relatórios ganha um topo com o período e a exportação, e cada bloco (OS, financeiro, garantia, serviços) tem cabeçalho com uma linha de explicação, os números principais em quadros e os detalhes em linhas de duas colunas; serviços realizados viram tabela com números alinhados e estado vazio escrito. Cor só quando significa algo e o valor é maior que zero: atenção para OS paradas e retornos aguardando decisão, verde para retornos cobertos, vermelho para resultado bruto negativo e estornos. Nenhum número, fórmula ou permissão muda. (2) O botão de tema mostra a lua (ativar escuro) ou o sol (ativar claro), com o nome em `aria-label` e `title` para leitor de tela e teclado. (3) Abaixo do nome do produto e da loja, a barra mostra a logomarca se existir `public/brand/logo.svg` (ou `.png`, `.webp`); sem o arquivo, nada aparece. A logomarca é a do dono (MM System Creator), enviada por ele como imagem e vetorizada em SVG (formas traçadas por cor a partir de uma ampliação de 4 vezes, degradês refeitos como vetor e fundo transparente, assentado direto na barra, que é escura nos dois temas). Na barra vai a versão compacta (`logo.svg`: símbolo MM e SYSTEM CREATOR), porque o nome e o lema ficariam ilegíveis em 40 px; a versão completa, com nome e lema, fica em `public/brand/logo-completa.svg`; texto alternativo em `config/tecnocel.php` (`logo_alt`). É igual para todas as lojas; logomarca por loja exigiria envio de arquivo e fica fora desta decisão.
- **Consequências:** parciais de relatório, `app.css` (classes de relatório, tabela, `topo-logo`, `tema-alternar` e os tokens `--icone-lua` e `--icone-sol`), `LayoutComposer::logo()`, `public/brand/logo.svg`, ícone da aba com o símbolo MM (`favicon.svg`, `favicon.ico`, `apple-touch-icon.png`, pedido do dono: "quero que apareça ali a minha logomarca"), `tema.js`; testes ReportScreenTest, ThemeTest, LogoTest (inclui SVG sem script, evento nem endereço externo), tema.spec.js (contraste também em /relatorios) e visual.spec.js (capturas de /relatorios).
- **Requisitos afetados:** REQ-015, REQ-029; QA-D (acessibilidade).

## D-37 — Depois do login, sempre o painel

- **Status / data:** DECIDIDO, 2026-11-19 (dono: "toda vez quando eu fizer o login, em vez de ir direto para usuário, eu quero que passar sempre para a página principal, que é painel"; no Chrome o login caiu em Usuários).
- **Causa:** o Fortify manda para o endereço pretendido (a página aberta antes de a sessão expirar ou do pedido de senha recente) e só usa `/painel` se não houver um.
- **Decisão:** o login e o desafio de MFA respondem sempre com o painel e descartam o endereço pretendido (`App\Http\Auth\RedirectToPanel`, registrado no FortifyServiceProvider). A confirmação de senha recente continua voltando para a tela de onde veio.
- **Consequências:** LoginDestinationTest (2); LoginTest e TwoFactorTest seguem passando.
- **Requisitos afetados:** REQ-015.

## D-38 — Gráficos de lucro e gastos no relatório

- **Status / data:** DECIDIDO, 2026-11-19 (dono: "um dashboard relacionado a gráficos, mostrando principalmente o lucro e os gastos").
- **Decisão:** no topo do relatório, o bloco "Lucro e gastos": (1) barras do período com faturamento, custos (diretos + garantia) e resultado bruto; (2) colunas de faturamento e custos e linha do resultado bruto nos 12 meses que terminam no mês do fim do período (no anual, janeiro a dezembro), com a tabela dos números mês a mês. Cada mês vem de `FinancialIndicators::result`, o mesmo cálculo do bloco Financeiro; o CSV não muda. O nome na tela é "resultado bruto", porque despesas gerais da loja não existem no sistema (G-31).
- **Como:** SVG desenhado pelo servidor, sem biblioteca nem script, com classes em vez de estilo inline (CSP) e contas inteiras em centavos. Cor com sentido: marca = faturamento, atenção = custos, ok = resultado, erro = resultado negativo, abaixo da linha do zero. Período sem movimento mostra um aviso, não barras zeradas.
- **Consequências:** `MonthlyTrend`, `ReportCharts`, parcial `charts.blade.php`; ReportChartsTest (3), ReportScreenTest (estado vazio) e tema.spec.js (contraste 3:1 das barras, da linha e dos pontos nos dois temas).
- **Requisitos afetados:** REQ-029; QA-D (acessibilidade).

## D-39 — Abrir OS enxuta no celular e orçamento já na abertura

- **Status / data:** DECIDIDO, 2026-11-19; implementado em 2026-11-20 (dono: "muita informação para ser preenchida… quem acessa por telefone não"; "colocar a peça… e o valor da cobrança junto com a mão de obra" na própria OS).
- **Decisão do dono (respostas de 2026-11-19):** (1) recolher os opcionais: na tela ficam marca, modelo, defeito e desbloqueio (botões grandes); IMEI, cor, condições, acessórios e prazo vão para "Mais detalhes (opcional)", fechado; nenhum campo é removido (critério 4 intacto); campos com fonte de 16 px ou mais e lista de marcas comuns. (2) Orçamento opcional na abertura (itens de peça e de mão de obra com o valor cobrado do cliente; o custo da peça para a loja continua no livro de custos, separado). Com a caixa "Cliente aprovou agora", a aprovação é registrada como presencial (quem aprovou, funcionário, data) e a OS segue para conserto ou para aguardando peça; sem a caixa, o orçamento é enviado e a OS fica aguardando aprovação. Pagamento continua só depois de aprovado (D-22). (3) Administrador e atendente podem lançar o orçamento na abertura (muda a PERMISSIONS_MATRIX: a transição 1, iniciar diagnóstico, passa a aceitar `quote.draft`). O texto do diagnóstico não é gravado nesse caminho: o defeito informado fica na OS e registrar diagnóstico continua só com administrador e técnico. Como a OS em diagnóstico exige técnico atribuído (motor de transições), o formulário pede o técnico responsável quando há orçamento.
- **Como:** `OpenServiceOrderAtCounter` encadeia, numa transação só, OpenServiceOrder, AssignTechnician, StartDiagnosis, CreateQuoteDraft, UpdateQuoteDraft, SubmitQuote e, se marcado, ApproveQuote (canal in_person), pelo motor de transições, com a chave de criação valendo também para o orçamento. Form.php perto de 150 linhas (orçamento em parcial próprio).
- **Testes previstos:** abertura e orçamento atômicos; duplo clique sem segundo orçamento; eventos de transição; papéis permitidos e negados; pagamento só depois de aprovado; sem rolagem horizontal em 375 px; envio com erro, correção e novo envio (mesmo padrão do teste intermitente de foto).
- **Requisitos afetados:** REQ-015, OS-009, OS-012, critérios 4, 6 e 7 (§40).

## D-40 — Fotos da OS até 25 MB e 108 MP

- **Status / data:** DECIDIDO, 2026-11-20 (dono: "aumentar o limite de MB da imagem… só 10 MB, as imagens hoje em dia são maiores").
- **Decisão:** tamanho máximo de 25 MB e até 110 milhões de pixels (fotos de 50 MP e 108 MP passam). A foto continua recodificada e reduzida a 2048 px no maior lado, sem EXIF nem GPS; a bomba de pixels (cabeçalho com dimensões enormes) segue recusada antes de decodificar. Limites alinhados em todas as camadas: regra do sistema, validação do Livewire, envio temporário do Livewire, PHP (upload 26M, post 28M), nginx (28m, também no ambiente de teste de navegador). O limite de memória geral do PHP fica em 512M; só o processamento de uma foto acima de 30 MP sobe para 1024M, porque a VPS é dividida e o PHP-FPM roda até 5 processos.
- **Consequências:** AttachmentUploadTest (limite de 25 MB, arquivo de 11 MB já não é recusado pelo tamanho, foto real de 50 MP aceita e guardada em 2048 x 1536).
- **Requisitos afetados:** SEC-014, T-09.

## D-41 — Retorno em garantia coberto sai com garantia nova

- **Status / data:** DECIDIDO, 2026-11-20 (dono: "se um aparelho voltou enquanto estava na garantia, ele deve receber uma nova quando sai"). Resolve G-25 (a).
- **Decisão:** o retorno em garantia coberto, consertado e entregue, gera garantia nova contada da nova entrega, como qualquer conserto. G-25 (b), abertura de retorno fora do prazo, segue como está (permitida, com o prazo apurado gravado e decisão humana).
- **Consequências:** IssueWarranty deixa de pular o retorno coberto; WarrantyReturnTest (G3-06) passa a exigir a garantia nova; WARRANTY_RULES seção 4.
- **Requisitos afetados:** OS-M05 (garantia), D-03.

## D-42 — Despesas da loja e vendas avulsas de peças e acessórios, com lucro líquido

- **Status / data:** DECIDIDO, 2026-11-20 (dono: "todas as despesas da loja devem ter como entrar e todos os lucros também, com venda de peças e acessórios"). Resolve G-31. Muda o escopo do AGENTS.md seção 3, que excluía venda de produtos.
- **Decisão (padrões escolhidos pelo agente, a pedido do dono "pode resolver"; o dono pode mudar):**
  1. **Despesas** (`store_expenses`): categoria (aluguel, energia, água, internet, telefone, salários e pró-labore, impostos e taxas, divulgação, manutenção da loja, material de uso, outras), descrição, valor e o dia da despesa (escolhido, nunca no futuro). Só administrador lança; anular pede senha recente e motivo.
  2. **Vendas avulsas** (`store_sales`): peça ou acessório, descrição, quantidade, preço de venda, custo opcional (para o lucro) e forma de pagamento. Administrador e atendente lançam com a hora do servidor; só administrador anula, com senha recente e motivo. Sem estoque, sem nota fiscal e sem vínculo com cliente (sem dado pessoal novo).
  3. **Sem contar duas vezes:** compra de peça usada numa OS vai como custo da OS; peça vendida no balcão leva o custo na venda; as categorias de despesa são só custos de operação. A tela de despesas diz isso.
  4. **Relatório:** o faturamento continua sendo só o dinheiro das OS (D-04). Linhas novas: vendas, custo das vendas, despesas, receita total (faturamento + vendas) e lucro líquido (resultado bruto + vendas − custo das vendas − despesas). Os gráficos da D-38 passam a mostrar receita, gastos e lucro líquido. O CSV traz as mesmas linhas (D-29).
  5. **Correção:** igual ao livro de custos (T-11): somente inserção, anulação com motivo; o lançamento conta na sua data e a anulação no período dela, então mês fechado não muda.
- **Consequências:** migração `2026_11_26_100000`, tabelas com RLS forçada, gatilhos de imutabilidade e o app sem DELETE; permissões `expense.record`, `expense.void`, `sale.record` e `sale.void`; telas /vendas e /despesas no menu; StoreOperationsCalculator; testes StoreLedgerTest, StoreLedgerRlsTest, StoreLedgerScreensTest, StoreOperationsReportTest, ReportChartsTest e vendas-despesas.spec.js.
- **Requisitos afetados:** REQ-029 (relatórios), FIN (novas linhas), AGENTS seção 3 (escopo).

## D-43 — Garantia legal de 90 dias a partir da retirada

- **Status / data:** DECIDIDO, 2026-11-20 (dono: "90 dias de garantia"). Resolve G-13 sem parecer jurídico, por decisão do dono.
- **Base:** CDC art. 26, II: "noventa dias, tratando-se de fornecimento de serviço e de produtos duráveis"; §1º: a contagem começa "do término da execução dos serviços" (textos conferidos no Planalto em 2026-11-20: CDC arts. 26 e 27, LGPD arts. 6º III, 15 e 16, Marco Civil art. 15).
- **Decisão:** 90 dias corridos no fuso da loja, contados da **retirada** do aparelho. A retirada nunca vem antes do término do serviço, então o cliente nunca tem prazo menor que o da lei; e aparelho esquecido na loja não perde garantia enquanto espera. A garantia contratual da loja continua se somando (OS-019). Vale para toda entrega (parâmetro com vigência desde 2000-01-01, migração `2026_11_27_100000`).
- **Consequências:** o termo e a tela da OS passam a mostrar "90 dias a partir de <retirada>"; o retorno em garantia grava "dentro do prazo" ou "fora do prazo" em vez de "pendente". O caminho "pendente" segue existindo para entrega anterior à vigência.
- **Limite:** não é parecer jurídico; se um advogado orientar outro marco, troca-se por um novo parâmetro com nova vigência (a tabela guarda o histórico).

## D-44 — Política LGPD: papéis, incidente e guarda dos dados

- **Status / data:** DECIDIDO, 2026-11-20 (dono: "use as orientações da LGPD"). Resolve G-15 e G-16 pelas regras da lei e da ANPD, sem parecer jurídico.
- **Papéis (LGPD art. 5º VI e VII):** cada loja é **controladora** dos dados dos seus clientes; o Tecnocel é **operador** e só trata conforme as instruções da loja (art. 39). O Tecnocel é controlador dos dados das contas de usuários e dos registros da plataforma.
- **Incidente (Res. CD/ANPD 15/2024, arts. 6º e 9º, já conferidos em LGPD_ANPD.md):** a loja comunica à ANPD e aos titulares em até 3 dias úteis do conhecimento de que dados pessoais foram afetados (prazo em dobro para agente de pequeno porte). O Tecnocel avisa a loja **em até 24 horas** do conhecimento e entrega as informações técnicas.
- **Guarda dos dados (LGPD art. 6º III necessidade; arts. 15 e 16):**

| Dado | Por quanto tempo | Motivo |
| --- | --- | --- |
| OS, orçamentos, pagamentos, garantias, vendas e despesas | 5 anos depois da entrega ou do cancelamento da OS (ou do lançamento) | CDC art. 27: 5 anos para pedir reparação; prova do serviço e do dinheiro |
| Cadastro do cliente | Enquanto houver OS dentro do prazo acima; depois, anonimizar | Necessidade |
| Fotos da OS | Até 30 dias depois do fim da garantia legal (90 dias da retirada), ou seja, 120 dias da retirada; OS ainda na loja: enquanto estiver aberta | Prova do estado do aparelho durante a garantia; minimização |
| Registros de acesso e eventos de segurança | 12 meses (mínimo legal de 6 meses) | Marco Civil art. 15 |
| Auditoria das alterações de cadastro (`audit_entries`, D-55) | 5 anos da alteração (PROVÁVEL) | Mesmo prazo dos registros de OS e dinheiro (CDC art. 27): prova de quem mudou preço, cadastro ou dados da loja. Guarda o usuário que fez (dado pessoal do funcionário), nunca o valor de dado pessoal do cliente. Nada vence antes de 2031-11; a eliminação automática entra no `retention:purge` antes disso (G-32) |
| Mensagens de WhatsApp | 90 dias depois do envio | Minimização |
| Consentimentos e opt-outs | Enquanto durar o tratamento e mais 5 anos | Prova de que o consentimento existiu |
| Backups cifrados | 30 dias (rotação já configurada) | Recuperação |

- **Cumprimento:** a política vale desde já. A eliminação automática (fotos, mensagens e registros vencidos) é o próximo lote: precisa de uma mudança no banco para permitir a eliminação pelo sistema, com registro de quem e quando. Até lá, o administrador remove fotos pela tela, com motivo.
- **Fora daqui:** prazo fiscal e contábil (a confirmar com o contador; os 5 anos acima já cobrem o prazo usual); encarregado (DPO) de cada loja, que a loja indica (agente de pequeno porte pode ter só um canal de contato, Res. CD/ANPD 2/2022 art. 11).

## D-45 — Pós-venda só para OS consertada

- **Status / data:** DECIDIDO, 2026-11-20 (dono: "a opção A"). Resolve G-26.
- **Decisão:** a mensagem de pós-venda (7 dias depois da entrega, só com consentimento) continua só para OS entregue com desfecho "consertado". Recusa e devolução sem conserto não recebem: a mensagem pergunta sobre um conserto que não houve, e enviar menos combina com a minimização da LGPD (D-44). Uma mensagem de oferta para quem não consertou seria marketing, com consentimento e modelo próprios, e fica fora.
- **Consequências:** nenhuma mudança de código; o comportamento atual (lote 4.1) passa a ser decisão.
- **Requisitos afetados:** REQ do pós-venda (lote 4.1), D-09.

## D-46 — Eliminação automática dos dados vencidos

- **Status / data:** DECIDIDO, 2026-11-20 (dono: "sim concordo", em resposta à proposta de fazer a eliminação automática). Cumpre a tabela de guarda da D-44.
- **O que já elimina (`retention:purge`, todo dia às 03:30, uma loja ativa de cada vez):**
  - **Fotos da OS:** OS entregue: 120 dias da retirada ou 30 dias depois do fim da garantia (legal mais a extra da loja), o que vier depois. OS cancelada: 120 dias do cancelamento. OS ainda na loja: nunca. Retorno em garantia aberto segura as fotos da OS original; depois de entregue, vale também o prazo dele. A foto é marcada como removida pelo sistema (motivo fixo `retencao_automatica`, o único aceito pelo banco sem usuário), com evento na OS, e o arquivo sai do disco depois do commit.
  - **Arquivos de fotos removidas à mão:** saem do disco 30 dias depois da remoção (a linha continua, como prova de quem removeu e por quê).
  - **Mensagens de WhatsApp:** em estado final e com mais de 90 dias, perdem telefone, variáveis e erro (`redacted_at`); a linha e o status ficam.
  - **Registro:** cada execução que elimina algo grava um `retention_purged` na loja, só com as contagens (LGPD art. 37).
  - **Simulação:** `php artisan retention:purge --dry-run` mostra as contagens por loja sem apagar nada.
- **O que ainda não elimina, com a data em que vence:**
  - **Eventos de segurança (12 meses):** os primeiros vencem em novembro de 2027. São somente inserção, protegidos até contra o dono, e apagar exige uma função privilegiada nova, acima do limite de três (decisão necessária antes de 2027-11).
  - **OS, financeiro e cadastro (5 anos):** os primeiros vencem em novembro de 2031.
  - **Loja suspensa:** o job pula loja suspensa (proteção de isolamento); os dados dela vencem, mas só são eliminados quando a loja é reativada. Lacuna conhecida.
- **Recuperação:** depois da eliminação, o único caminho de volta é o backup cifrado (rotação de 30 dias).
- **Mudada pela D-71 (2026-11-29):** fotos da OS entregue até o fim da garantia, sem a folga de 30 dias e sem o mínimo de 120 dias; fotos criptografadas no disco; a senha de desbloqueio entra na eliminação.
- **Consequências:** migração `2026_11_28_100000`; PhotoRetention, PurgeExpiredData e o comando agendado; tipo `retention_purged` no catálogo de auditoria; PurgeExpiredDataTest (7).

## D-47 — Quadro das OS como tela padrão de Ordens de serviço

- **Status / data:** DECIDIDO, 2026-11-21 (dono: um quadro "dos pendentes, em conserto, retirada e entregue, sendo que entregue pode ser menor porque seria só para controle"; escolheu a sugestão recomendada).
- **Decisão:** /ordens abre num quadro com quatro colunas: Pendentes (recebido, em diagnóstico, aguardando aprovação e aguardando peça), Em conserto, Retirada (pronto para retirada) e Entregues (só os últimos 7 dias, coluna mais estreita). Canceladas ficam só na lista. Cada cartão mostra número, aparelho, cliente, etiqueta da situação com cor de sentido, há quantos dias está na etapa (destaque acima de 3 dias), técnico e os avisos "Prazo vencido" e "Pronto há mais de 30 dias"; nunca valores. No celular, abas mostram uma coluna por vez; a partir de 64rem, as quatro lado a lado. O cartão abre a OS; mudar de etapa continua pelos botões da OS, com as regras do motor de transições (sem arrastar). A lista com busca e filtros fica em "Ver em lista" (?view=lista) e abre sozinha quando o painel manda um filtro. Mesma visibilidade da lista: técnico só vê as OS atribuídas a ele. Até 60 cartões por coluna, com link para a lista.
- **Consequências:** BuildServiceOrderBoard (só leitura), parcial do quadro, resources/css/quadro.css (o app.css estava perto do limite de 300 linhas); ServiceOrderBoardTest (4); testes da lista passam a abrir ?view=lista; ordens.spec.js confere o quadro em 375 e 1280 px.
- **Requisitos afetados:** OS-003 (lista e acompanhamento), REQ-015.

## D-48 — Serviços realizados com peças; entregues só nos relatórios

- **Status / data:** DECIDIDO, 2026-11-21 (dono: "Serviços realizados está zerado, sendo que já tenho 2 serviços concluídos" e "em vez de em OS aparecer o concluído, colocar só em relatórios").
- **Defeito achado:** na homologação, a OS consertada e entregue tinha um orçamento só com itens do tipo peça; o indicador "Serviços realizados" (D-29, R-5) só contava itens do tipo serviço e a deixava de fora. A outra OS entregue foi recusada (sem conserto) e corretamente não entra.
- **Decisão:** "Serviços realizados" passa a listar serviços **e peças** do orçamento aprovado das OS concluídas no período, com a coluna Tipo; no CSV, peças saem na seção "Peças usadas (itens)" e serviços em "Serviços realizados (itens)" (a descrição continua no início da célula, onde vale a proteção contra fórmula). O quadro das OS (D-47) perde a coluna Entregues: fica Pendentes, Em conserto e Retirada; as entregas aparecem nos relatórios (aparelhos entregues e serviços realizados) e na lista ("Ver em lista").
- **Consequências:** ServiceIndicators (agrupa por tipo e descrição), parcial de serviços, ReportCsv, BuildServiceOrderBoard e quadro.css; ServicesWithPartsTest reproduz o caso real; IndicatorsTest e ServiceOrderBoardTest atualizados para a regra nova.
- **Requisitos afetados:** REQ-029 (indicador 6 do REPORTS_CATALOG), OS-003.

## D-49 — Detalhe da OS com o essencial no topo e o resto recolhido

- **Status / data:** DECIDIDO, 2026-11-21 (dono: "ainda acho muitas informações quando vou em ordem de serviços" e "as informações ideais e com a opção de colocar mais como opcional"; aceitou a combinação recomendada A + B + C).
- **Decisão:** (A) no topo, um resumo com cliente e telefone, aparelho, defeito, serviço a realizar, prazo e técnico, seguido das ações da etapa; (B) cada bloco de ação só aparece na etapa em que é usado: atribuir técnico enquanto não há técnico, diagnóstico enquanto a OS está recebida ou em diagnóstico, pagamentos no alto só quando a OS já recebe dinheiro (orçamento aprovado) ou tem lançamento (antes disso, recolhidos), e entrega e garantia como já eram; (C) em "Mais informações (opcional)", recolhidos: dados completos do cliente e do aparelho (IMEI, cor, condições, acessórios, desbloqueio, entrada, quem recebeu, diagnóstico), trocar técnico, fotos, ajustes de cobrança e custos, e histórico.
- **Sem mudança de regra:** nada saiu da tela nem mudou de permissão; os blocos recolhidos guardam o aberto/fechado depois de uma ação (`wire:ignore.self` com `wire:key` próprio em cada bloco, conferido no orcamento.spec.js).
- **Consequências:** show.blade.php e o parcial assign-form; ServiceOrderDetailLayoutTest; ordens.spec.js e anexos.spec.js abrem os blocos recolhidos antes de conferir; orcamento.spec.js confere que "Ver fotos" aberto continua aberto depois de atribuir o técnico.
- **Requisitos afetados:** nenhum requisito novo; muda só a apresentação do detalhe da OS (mesmos dados e permissões).

## D-50 — Venda de aparelho celular e estoque de peças, acessórios e aparelhos

- **Status / data:** DECIDIDO, 2026-11-21 (dono: "na parte de vendas quero ter a opção de vendas de aparelhos celulares, com modelo, marca e valor" e "uma aba para salvar estoque de peças, acessórios e aparelhos, ao lado da venda"). Escolhas do dono: aparelho com o essencial e IMEI; baixa automática ao escolher do estoque; peças da OS ainda sem baixa; estoque com histórico e alerta. No mesmo dia, o código de barras do item e o leitor físico entraram aqui (o dono enviou um prompt de leitor de código de barras; o resto dele ficou para a D-53, ver G-32). Muda o escopo do AGENTS.md seção 3, que excluía estoque.
- **Decisão:**
  1. **Venda de aparelho:** `store_sales` aceita o tipo aparelho, com marca, modelo e estado (novo, seminovo ou usado) obrigatórios, IMEI (15 dígitos com verificador, a mesma regra da OS), cor e armazenamento opcionais e quantidade 1. O banco recusa aparelho sem esses campos e peça ou acessório com eles; os campos novos entram no gatilho de imutabilidade.
  2. **Estoque:** `stock_items` (tipo, nome, código de barras, campos do aparelho, custo, preço sugerido, estoque mínimo, arquivamento) e o livro `stock_movements` (entrada, baixa por venda, devolução por venda anulada e ajuste com motivo), somente inserção até para o dono, com a regra de sinal de cada tipo e uma baixa e uma devolução por venda no próprio banco. O saldo é a soma do livro; não há coluna de quantidade que possa divergir.
  3. **Baixa:** a venda escolhida do estoque pega tipo, nome, aparelho e custo do item no servidor e baixa na mesma transação, com a linha do item travada: duas vendas da última unidade não passam e o saldo nunca fica negativo. Anular a venda devolve a quantidade. IMEI de aparelho com saldo no estoque não vende avulso.
  4. **Aparelho é uma unidade por item** (IMEI único na loja, saldo entre 0 e 1). O aparelho que volta para a loja entra no mesmo item, pela entrada. Aparelho não tem código de barras de produto: é achado pelo IMEI (o código da caixa).
  5. **Código de barras:** texto, nunca número (zeros à esquerda ficam); EAN-8, UPC-A, EAN-13 e GTIN-14 com dígito verificador, o resto como Code 128 (ASCII visível, até 48); único na loja; consulta por igualdade exata. O leitor USB ou Bluetooth funciona como teclado no campo "Código de barras ou IMEI" (Enter busca); nos campos de código do cadastro, o Enter não envia o formulário. Ler o mesmo código de novo na venda soma 1. Sem código interno gerado e sem etiquetas.
  6. **Permissões:** `stock.view` e `stock.record` (administrador e atendente: ver, cadastrar, dar entrada, mudar preço, custo, mínimo e código, arquivar com saldo zero) e `stock.adjust` (só administrador, com MFA, senha recente e motivo). O técnico não acessa o estoque.
  7. **Lucro:** a compra de mercadoria **não** é despesa; o custo entra no lucro quando o item é vendido (custo da venda). Lançar a compra também em Despesas contaria em dobro; o aviso está nas telas de Estoque e Despesas e no manual.
- **Fora:** nota fiscal, compras, fornecedores, etiquetas, carrinho e câmera (D-53), baixa de peça pela OS.
- **Consequências:** migração `2026_11_29_100000_create_stock_tables`; domínio `app/Domain/Stock` (Barcode, StockLedger, DeviceData, StockInput, Actions, Policy); RecordStoreSale e VoidStoreEntry passam pelo StockLedger; telas Vendas (aparelho, leitura do código, "Do estoque") e Estoque (lista, cadastro, item com entrada, ajuste, edição e histórico); rótulo do relatório e do CSV "Vendas no balcão (peças, acessórios e aparelhos)"; teste de dinheiro sem float cobre o domínio Stock.
- **Requisitos afetados:** REQ-029 (indicador 15 do REPORTS_CATALOG), SEC (RLS e permissões novas na PERMISSIONS_MATRIX), FIN (custo da venda).

## D-53 — Leitura do código de barras pela câmera do celular

- **Status / data:** DECIDIDO, 2026-11-21 (dono: "ainda não tem a opção de usar o celular (câmera) para ler e salvar no estoque ou vender o produto" e "deixar a opção de usar a câmera ao lado de onde pode digitar; assim que ler com o celular, preencher automaticamente o campo"). O dono passou a câmera à frente da auditoria (D-55) e aprovou a biblioteca. O carrinho (venda com vários itens) continua na fila (G-32).
- **Biblioteca:** zxing-wasm 3.1.6, versão exata (MIT, mantida, publicada em 2026-10-19, npm audit sem advisories em 2026-11-21). Comparada com @ericblade/quagga2 1.13.0 (JavaScript puro, sem mudar a CSP, mas pior em câmera de celular); @zxing/library em manutenção mínima e html5-qrcode sem versão desde 2023 foram descartadas. Não depende só da API BarcodeDetector, que falta em vários navegadores.
- **Decisão:**
  1. O botão "Ler pela câmera" fica ao lado do campo do código na venda e no estoque (lê e já busca, como o Enter do leitor USB), no código de barras do cadastro e da edição do item e no IMEI do aparelho (só preenche). Lê EAN-13, EAN-8, UPC-A, UPC-E e Code 128 (o IMEI da caixa vem em Code 128).
  2. A câmera abre numa janela com o vídeo e uma mira, prefere a câmera traseira, oferece lanterna quando o aparelho tem e troca de câmera quando há mais de uma. Uma leitura preenche o campo e fecha a câmera: um produto parado na frente dela não soma várias vezes; ler de novo de propósito usa o mesmo caminho do leitor (mesmo código soma 1 na venda).
  3. **Privacidade:** a imagem é lida no aparelho; só o texto do código vai para o campo e segue o caminho normal (o servidor valida e procura por igualdade exata, D-50). Nada de imagem é enviado nem guardado. A câmera é desligada ao ler, ao fechar, ao trocar de página ou ao esconder a aba.
  4. **Segurança:** CSP com `'wasm-unsafe-eval'` em `script-src` (só WebAssembly; `eval` de JavaScript continua proibido) e `Permissions-Policy: camera=(self)`. O `.wasm` é servido pelo próprio sistema e só baixa ao abrir a câmera (o JavaScript principal continua com 8 KB). Sem HTTPS ou sem permissão, a janela explica e a digitação e o leitor USB seguem funcionando.
- **Consequências:** `resources/js/leitor-camera.js`, botões nas telas de venda e estoque, estilos em `estoque.css`, SecurityHeaders e SecurityHeadersTest, camera.spec.js (câmera falsa com um EAN-13 desenhado), VERSIONS e SECURITY_BASELINE.
- **Não verificado:** celulares e tablets reais (o teste usa o Chromium com câmera falsa); foco e luz reais.

## D-55 — Auditoria: registro das alterações e tela para o administrador

- **Status / data:** DECIDIDO, 2026-11-21 (dono: "quero que tenha a auditoria para salvar as informações que forem feitas" e "é para ter dentro do sistema para ficar salvo alterações, mudanças, de quem foi que fez"). Escolhas do dono: tela e registro do que faltava; logo depois da D-50 (a câmera, D-53, passou à frente a pedido dele).
- **Mapa (o que já tinha registro e o que faltava):** OS, orçamentos, garantias, fotos, pagamentos, estornos, ajustes e custos ficam em `service_order_events` e nos próprios livros (quem lançou e quem anulou); vendas, despesas e movimentos de estoque guardam quem lançou e quem anulou; login, senhas, MFA, usuários, papéis, termos de garantia, pós-venda, exportações e eliminação automática ficam em `security_events`. **Faltavam:** cadastro e edição de cliente (sem histórico nenhum), dados da loja (só o último que mexeu, sem o anterior) e preço, custo, mínimo, código e arquivamento do item do estoque. O rascunho de orçamento ainda não enviado continua sem histórico próprio (o enviado fica congelado na versão).
- **Decisão:**
  1. Tabela `audit_entries`: loja, quem fez, quando, a ação, o registro alterado (sem FK, porque o cliente pode ser apagado pela D-54) e o que mudou. Somente inserção até para o dono (gatilho), RLS forçada, o app só lê e insere.
  2. Um gravador só (`RecordAuditEntry`), chamado dentro da transação da alteração: se ele falhar, a alteração também não vale. A ação (`AuditAction`) decide o que entra: valor de antes e depois só de campo sem dado pessoal (preço, custo, mínimo, código de barras, arquivamento e nome fantasia); de cliente e de razão social, CNPJ/CPF, telefone e endereço da loja, só o nome do campo que mudou. Sem mudança, nada é gravado. Um teste confere que as cinco Actions chamam o gravador.
  3. Tela **Auditoria** (menu, só administrador, `security_event.view` com MFA): uma fonte por vez (alterações de cadastro, acessos e segurança, OS, pagamentos, vendas, despesas e estoque), 25 por página, período padrão dos últimos 30 dias (até 366), filtro por usuário; somente leitura, com link para o cliente, o item ou a OS. Eventos da plataforma (sem loja) nunca aparecem. Endereço IP não é mostrado.
  4. **Guarda:** 5 anos (linha nova na tabela da D-44); nada vence antes de 2031-11.
- **Consequências:** migração `2026_11_30_100000_create_audit_entries_table`; `app/Domain/AuditTrail` (AuditAction, RecordAuditEntry, AuditEntry, AuditLabels, ListAuditTrail), separado de `app/Domain/Audit`, que a plataforma usa e não pode tocar em dado de cliente (D-07, PlatformSurfaceTest); CreateCustomer, UpdateCustomer, UpdateStoreSettings, UpdateStockItem e ArchiveStockItem gravam; tela `/auditoria`; catálogo do SECURITY_BASELINE e AuditCatalogTest cobrem `audit_entries`.
- **Requisitos afetados:** SEC-026 (auditoria), LGPD (minimização: sem valor de dado pessoal no registro).

## D-51 — Despesas fixas lançadas no vencimento, com reajuste anual

- **Status / data:** DECIDIDO, 2026-11-21 (dono: "a opção de deixar despesas fixas como aluguel, internet, que têm reajuste apenas anualmente"; escolhas: lançamento automático no dia; aviso e novo valor no reajuste; lote próprio).
- **Decisão:** cadastro `store_recurring_expenses` (categoria, descrição, valor, dia do vencimento, mês do reajuste, primeiro mês, último ano reajustado, encerramento), só administrador; não se apaga, encerra-se. O comando diário `expenses:post-recurring` (06:00) lança em `store_expenses` a despesa do mês no dia do vencimento (dia 31 vira o último dia de meses curtos), com o valor atual e quem cadastrou, ligada à despesa fixa e ao mês; o banco aceita **um lançamento por despesa fixa e mês**, então rodar de novo ou ao mesmo tempo não duplica, e o lançamento anulado não volta sozinho. Se o agendador ficar parado, recupera até 3 meses para trás. Primeiro lançamento: no mês do cadastro se o vencimento ainda não passou, senão no seguinte. No mês do reajuste, a tela avisa e pede novo valor, percentual (ex.: 4,5) ou "manter"; vale dali em diante; antes e depois na auditoria (D-55).
- **Consequências:** migração `2026_12_02_100000_create_recurring_expenses` (também recria o gatilho de imutabilidade das despesas com as colunas novas); StoreRecurringExpense, CreateRecurringExpense, AdjustRecurringExpense, EndRecurringExpense, PostRecurringExpenses e o comando; bloco "Despesas fixas" na tela Despesas; RecurringExpensesTest.

## D-52 — Serviços realizados com uma linha por OS

- **Status / data:** DECIDIDO, 2026-11-21 (dono: "em vez das informações que tem lá, colocar nome do cliente, modelo do aparelho e item; ter a opção de clicar em cima e verificar o que foi feito e, em caso de problema na garantia, poder reabrir o atendimento").
- **Decisão:** no relatório, "Serviços realizados" mostra uma linha por OS concluída no período (até 200, mais recentes primeiro): cliente, protocolo, data da conclusão, aparelho, itens do orçamento aprovado e etapa atual. A linha inteira abre a OS, onde ficam o que foi feito, a garantia e a abertura do retorno (que já existiam). A soma por item continua em "Ver a soma por item". Só na tela (quem tem `report.view`): o CSV continua sem dado pessoal.
- **Consequências:** `app/Domain/Reports/ServicedOrders.php` (camada Reports, SQL com `store_id` explícito); parcial `services.blade.php`; ServicedOrdersTest.

## D-54 — Excluir cliente

- **Status / data:** DECIDIDO, 2026-11-21 (dono: "também quero ter a opção de excluir clientes"; escolhas: apagar sem OS, anonimizar com OS; só administrador).
- **Decisão:** `customers.delete` só do administrador, com MFA, senha recente e motivo. A Action sempre anonimiza primeiro (nome "Cliente removido", telefone zerado, WhatsApp e observações apagados, `anonymized_at`). Sem OS, mensagem, consentimento nem pós-venda ligados, o cadastro é apagado de vez; com histórico, fica anonimizado e as OS e os lançamentos continuam, sem identificar a pessoa (LGPD art. 16). O banco **só aceita apagar cliente já anonimizado** (gatilho) e as FKs barram quem tem histórico: nenhum DELETE apaga cliente em uso, nem por engano. Cliente excluído some da lista, da busca e da checagem de repetidos, não pode ser editado nem receber OS nova. Na auditoria fica só o motivo.
- **Mudança de regra:** o papel `tecnocel_app` ganhou DELETE em `customers`, limitado pelo gatilho; o CustomerRlsTest passou a conferir que cliente em uso não é apagado.
- **Consequências:** migração `2026_12_01_100000_allow_deleting_anonymized_customers`; DeleteCustomer; bloco "Excluir cliente" na tela do cliente; DeleteCustomerTest.
- **Complemento (2026-12-10, dono: "Sim, grupo 1"):** a exclusão também é barrada com OS em andamento ou com OS entregue e saldo a receber, como já acontecia com o fiado (D-72); sem nome e telefone a loja não teria a quem devolver o aparelho nem cobrar. Cancelada ou quitada a OS, a exclusão segue igual.

## D-53 (complemento) — Carrinho: venda com vários itens

- **Status / data:** DECIDIDO, 2026-11-21 (dono aprovou o carrinho em lote próprio e pediu "faça todos").
- **Decisão:** na tela Vendas, o código lido (leitor, câmera ou digitado) põe o item do estoque no carrinho; ler o mesmo código soma 1; dá para tirar item e mudar quantidade e preço. Nada sai do estoque antes de "Finalizar venda": a Action trava os itens em ordem de id, confere o saldo de todos e grava tudo de uma vez (tudo ou nada), uma linha de `store_sales` por item, com a baixa de cada um. O fechamento (`store_checkouts`) tem chave única por carrinho: duplo clique ou reenvio devolvem a mesma venda, sem baixa dupla. Cada item continua podendo ser anulado sozinho (volta ao estoque). A venda avulsa e a de aparelho continuam no formulário de baixo.
- **Consequências:** migração `2026_12_03_100000_create_store_checkouts` (recria o gatilho da venda com `checkout_id`); StoreCheckout, CheckoutCart, componente Cart; CheckoutCartTest; estoque.spec e camera.spec passam a usar o carrinho.

## D-56 — Termo de garantia em PDF na venda de aparelho

- **Status / data:** DECIDIDO, 2026-11-24 (dono: "sempre que fizer uma venda de um aparelho celular, gerar automaticamente um PDF de garantia: novos 1 ano, seminovos 6 meses e usados 3 meses", com um modelo em PDF e o texto do termo para melhorar). Escolhas do dono: cliente escolhido do cadastro (nome e telefone, sem CPF nem endereço); PDF gerado no servidor; frase legal neutra.
- **Decisão:**
  1. A venda passa a ter o cliente comprador (`store_sales.customer_id`, do cadastro, nunca cliente excluído) e um identificador público para o link (`public_id`). Na tela, a venda de aparelho (avulsa, da lista ou no carrinho) pede o cliente.
  2. Prazo pelo estado do aparelho, contado da data da compra: novo 1 ano, seminovo 6 meses, usado 3 meses (`DeviceCondition::warrantyMonths`).
  3. O PDF tem duas páginas, como o modelo: comprovante da venda (dados da loja, cliente, aparelho com IMEI e estado, valores e forma de pagamento) e o termo, com o texto do dono revisado. O texto diz "sem prejuízo da garantia legal prevista no Código de Defesa do Consumidor (Lei nº 8.078/1990)" e não afirma se o prazo da loja soma ou não com os 90 dias legais. Recomenda-se revisão por advogado.
  4. Nome, CNPJ/CPF, endereço e telefone da loja vêm dos dados da loja (nenhum nome de loja no código). A loja não tem logotipo cadastrado; o termo sai com o nome em texto.
  5. Logo depois da venda de aparelho aparece "Baixar termo de garantia (PDF)", e a lista de vendas mantém o link de cada aparelho. Quem registra venda (`sale.record`) baixa; outra loja, venda que não é de aparelho e venda anulada respondem 404.
  6. **Biblioteca:** dompdf/dompdf ^3.1.6 (LGPL-2.1; dependências php-font-lib e php-svg-lib LGPL, masterminds/html5 e sabberworm/php-css-parser MIT). A 3.1.6 corrige todos os avisos de segurança publicados (os seis de 2026 afetam versões abaixo dela; composer audit sem advisories em 2026-11-24). Uso direto, sem o pacote de integração com o Laravel. Roda sem acesso à rede, sem PHP nem JavaScript no documento e lendo só a própria pasta (chroot em `storage/app/dompdf`); todo texto entra escapado pelo Blade.
- **LGPD:** excluir um cliente com venda o anonimiza (a venda conta como histórico); o termo passa a sair como "Cliente removido".
- **Consequências:** migração `2026_12_04_100000_add_customer_to_store_sales` (recria o gatilho da venda com as colunas novas); `BuyerCustomer`, `WarrantyTermPdf`, `WarrantyTermController`, rota `vendas.termo`, view `pdf/termo-garantia`, trait `PicksBuyer`; WarrantyTermTest e termo-garantia.spec.js.

## D-57 — Logotipo da loja no termo de garantia

- **Status / data:** DECIDIDO, 2026-11-24 (dono: "coloque do lado direito, onde tem o espaço em branco", sobre o logotipo no termo da D-56).
- **Decisão:** em "Dados da loja", o administrador envia o logotipo (com senha recente). A imagem passa pela mesma validação e recodificação das fotos da OS (tipo real JPEG, PNG ou WebP, tamanho, sem metadados nem bytes alheios; transparência vira branco), tem as bordas brancas cortadas e é reduzida a 600 px no maior lado. Fica um JPEG por loja no disco de anexos, fora da pasta pública, com caminho montado só pelo `store_id` da sessão. O termo de garantia mostra o logotipo no canto direito do cabeçalho das duas páginas; sem logotipo, o cabeçalho fica só com os dados. Trocar ou remover fica na auditoria (`store_logo_changed`).
- **Logo feito para fundo escuro:** o dono mostrou que o logotipo do modelo tem letras brancas sobre fundo transparente; no papel branco elas sumiam. Quando o logotipo é transparente e a maior parte do desenho visível é clara (25% ou mais), ele vai sobre um fundo quase preto (#111418), com margem, como foi desenhado; logotipo de letras escuras continua no branco.
- **Consequências:** `StoreLogo`, `UpdateStoreLogo`, componente `StoreLogoForm`, cabeçalho em tabela na view do termo; StoreLogoTest.

## D-58 — Protocolo da OS por ano (001/26)

- **Status / data:** DECIDIDO, 2026-11-26 (dono: cada celular que entrar para manutenção tem um código "000/26", que recomeça do zero a cada ano e aparece sempre no pedido).
- **Decisão:** o protocolo da OS passa a ser número do ano com pelo menos três dígitos, barra e o ano com dois dígitos (001/26, 002/26 ... 1000/26). A primeira OS de cada ano, no fuso da loja (America/Fortaleza), recebe 001; cada loja tem a sua contagem. O ano completo fica em `service_orders.number_year` e a unicidade passa a ser `(store_id, number_year, number)`. O contador em `store_settings` guarda o ano da última reserva; se o ano mudou (ou o relógio voltou), a reserva segue do maior número já usado naquele ano, sob a mesma trava de linha. O protocolo aparece onde já aparecia o antigo "OS-0001": título e mensagem de abertura da OS, quadro, lista, ficha do cliente, orçamento, retorno em garantia, auditoria e relatório de serviços realizados. A busca aceita "12/26" (ou "012/2026"); só o número acha esse número em qualquer ano.
- **Dados existentes:** as OS já abertas ficam com o mesmo número e o ano de 2026 (todas foram abertas em 2026); a contagem de 2026 continua de onde parou.
- **Consequências:** migration `number_service_orders_by_year`, `ReserveProtocolNumber::advance($contador, $ano)`, `ServiceOrder::formatProtocol($numero, $ano)`, busca em `SearchServiceOrders`; YearlyProtocolTest.

## D-59 — Telas que se ajustam ao computador, tablet e celular (menu lateral)

- **Status / data:** DECIDIDO, 2026-11-26 (dono: "o sistema não está se adaptando à tela do computador, quero que ele se adapte a todos os tipos de telas: computador, tablet, celular"; "está muito simples... muito genérico").
- **Causa:** o conteúdo de todas as telas tinha largura máxima fixa de 52rem (832 px) e a barra 64rem; num monitor de 1366 a 1920 px tudo ficava numa coluna estreita no meio, e no celular o menu ocupava cerca de 330 px antes do conteúdo.
- **Decisão:** a partir de 64rem (1024 px), menu lateral fixo de 15rem com ícone e nome de cada tela, "Sair" no pé, e o conteúdo fluido até 92rem com respiro lateral proporcional. No celular e no tablet, a barra fica no topo e o menu vira uma grade de atalhos (ícone sobre o nome), todos à vista. A D-35 continua valendo: o menu fica sempre visível, sem botão de abrir e fechar (uma gaveta escondida exigiria nova decisão). No monitor largo, as seis etapas do painel ficam numa linha só. Rótulos de caixa de marcar e de opção passam a ter 44 px de alvo em toda tela, e as abas do quadro de OS cabem em 320 px.
- **Referências consultadas (padrões, não regra):** guias de layout de painel administrativo (menu lateral fixo no computador e compacto em telas menores) e textos sobre a reforma visual do Linear (navegação densa, pouco ruído). As fontes encontradas são em boa parte material de fornecedores de modelos prontos.
- **Consequências:** `resources/css/layout.css` (estrutura da tela, saiu do `app.css`), componente `x-icone` (um conjunto de ícones de traço único), classe `com-menu` no `body` do layout; `viewports.spec.js` passa a cobrir 14 telas em 320, 375, 768, 1024, 1280 e 1920 px e confere menu lateral e largura do conteúdo; `visual.spec.js` captura em 375, 768, 1366 e 1920 px.

## D-60 — Marca d'água com o logotipo no termo de garantia

- **Status / data:** DECIDIDO, 2026-11-26 (dono: "a logo não está saindo na garantia, verifique e corrija"; "pode colocar também como marca d'água a logo pegando toda a folha da garantia").
- **Diagnóstico:** o termo já imprimia o logotipo da loja quando ele existe (teste da D-57). Na homologação, o disco de anexos não tem logotipo nenhum: ele nunca foi enviado em "Dados da loja". A logo que aparece na barra do sistema é a marca do sistema (`public/brand`, D-36), outra coisa.
- **Decisão:** (1) com logotipo, o termo leva também uma marca d'água: o logotipo em cinza bem claro (12% do desenho sobre o branco), ocupando a largura útil da folha A4 (ou a altura, se for alto), centrado, nas duas páginas e atrás do texto. Logotipo feito para fundo escuro é invertido antes, para não virar um bloco escuro. A imagem é feita na hora a partir do JPEG já guardado; nada novo é gravado. (2) Na venda, depois de registrar aparelho, se a loja não tem logotipo, aparece o aviso de que o termo sai sem ele e onde enviar (o administrador vê o link para "Dados da loja").
- **Consequências:** `StoreLogoWatermark`, `WarrantyTermPdf`, view do termo, parcial `aviso-logo` nas telas de venda e carrinho; StoreLogoWatermarkTest.

## D-61 — Escolha de tipo, marca, modelo e armazenamento do aparelho

- **Status / data:** DECIDIDO, 2026-11-26, implementado em 2026-11-27 (dono: "melhorar a parte de venda e cadastro de celular, com tipo de aparelhos com uma aba de pesquisa e uma opção de selecionar a marca e modelo, depois de armazenamento").
- **Escolhas do dono (2026-11-26):** (1) lista pronta com as marcas e modelos mais vendidos no Brasil, à qual a loja acrescenta os que faltarem; (2) tipos: celular, tablet, relógio inteligente, fone e caixa de som; (3) armazenamento por modelo: depois do modelo aparecem só as capacidades que ele tem; (4) a mesma escolha vale na venda, no cadastro do estoque e na abertura da OS.
- **Garantia por tipo (dono, 2026-11-27):** só celular e tablet geram o termo de garantia da D-56 e têm IMEI; relógio e fone/caixa de som vendem sem termo e sem IMEI. A opção "Aparelho celular" da venda e do estoque passa a se chamar "Aparelho".
- **Decisão técnica:** o catálogo só sugere. Venda, estoque e OS continuam gravando marca, modelo e armazenamento como texto (relatórios, busca, termo e retorno em garantia leem esse texto) e ganham `device_type`; a OS ganha `device_storage`. As linhas antigas ficam sem tipo e contam como celular; nada é reescrito. A lista pronta fica no código, um arquivo por marca (`app/Domain/Devices/Catalog/Brands`), com fonte e data em `docs/research/DEVICE_CATALOG.md` (dados PROVÁVEIS). O que a loja acrescenta fica em `device_models` (`store_id`, RLS forçada, índice único sem diferença de maiúsculas), gravado só dentro da transação da venda, do estoque ou da OS, com a permissão delas: sem tela nem permissão nova. Na tela, o resultado da pesquisa é escolhido pela chave de marca e modelo (auditoria de 2026-11-27); nenhum texto do aparelho vem pronto do navegador para uma ação.
- **Erro de digitação (dono, 2026-11-27: "mesmo que escreva errado quero que apareça a forma correta para a pessoa clicar e aparecer os modelos"):** quando a pesquisa não acha nada, a tela mostra "Você quis dizer" com o texto corrigido pela lista ("samsumg galxy a15" vira "Samsung Galaxy A15"); tocar nele troca a pesquisa e mostra os modelos. A correção troca só palavras que não aparecem na lista, por distância de edição (1 erro em palavra de 4 ou 5 letras, 2 em 6 ou mais), não mexe em palavras de até 3 letras ("a15" não vira "a16") e só aparece se o texto corrigido achar modelos. O texto é refeito no servidor ao tocar (`SpellingSuggestion`, `DeviceCatalog::suggest`).
- **Consequências:** migration `create_device_catalog` (tabela, colunas e o gatilho de venda imutável com `device_type`), `DeviceType`, `BuiltInCatalog`, `DeviceCatalog`, `DeviceModel`, `RememberDeviceModel`, trait `PicksDevice` e parcial `devices/escolha` (estoque, venda e OS), `DeviceData` e `IntakeData` com tipo e armazenamento, `StoreSale::hasWarrantyTerm()`; testes DeviceCatalogTest, DevicePickerTest e aparelho.spec.js.

## D-62 — Logo do sistema no termo, vendas no resumo do painel e barra só com a logo

- **Status / data:** DECIDIDO, 2026-11-27 (dono: "o valor do resumo referente ao mês não está atualizando, só o relatório"; o termo de uma venda simulada "não saiu a logo do lado direito nem a marca d'água"; "inicialmente use a logo do sistema, mas quero que nos dados da loja tenha a opção de adicionar a logo, onde assim que for adicionada a logo deve ser substituída e a marca d'água também"; "tire esse nome que está acima da logo").
- **Resumo do painel:** o painel mostrava só o faturamento das OS (D-04); a venda no balcão aparecia só no relatório. O resumo do mês passa a ter "Vendas no balcão" e "Receita total (OS e vendas)", os mesmos números do relatório. O faturamento das OS continua separado.
- **Logo no termo:** a homologação não tinha logotipo da loja enviado (pasta vazia, nenhum envio no registro do servidor). Agora, sem o logotipo da loja, o termo usa a logo do sistema no cabeçalho e na marca d'água; o logotipo enviado em "Dados da loja" substitui os dois. A logo do sistema para o papel é um JPEG gerado uma vez de `public/brand/logo.svg` (letras brancas em cinza-escuro, mesmo tratamento do envio) por `scripts/brand/logo-termo.sh`, guardado em `resources/brand/logo-termo.jpg`. O aviso da venda diz que o termo sai com a logo do sistema e onde enviar a da loja.
- **Barra:** com logomarca, o nome do produto e da loja sai da tela e fica só para leitor de tela.
- **Consequências:** `StoreLogo::termBytes()` e `termDataUri()`, `UpdateStoreLogo::prepare()`, `StoreLogoWatermark`, `WarrantyTermPdf`, `painel.blade.php`, layout; PanelTest, LogoTest, StoreLogoTest e StoreLogoWatermarkTest.

## Decisões técnicas (T-xx)

As decisões técnicas estão em [decisions/TECHNICAL.md](decisions/TECHNICAL.md), no mesmo formato (T-01 a T-12). A numeração T-01 a T-04 mantém os candidatos reservados antes.

Modelo para nova entrada:

~~~
## D-xx / T-xx — Título
- **Status / data:** PROPOSTA | DECIDIDO, AAAA-MM-DD.
- **Contexto:**
- **Decisão:**
- **Motivo:**
- **Alternativas consideradas:**
- **Consequências:**
- **Requisitos afetados:** (IDs)
~~~

## D-63 — Painel com ações em cartões e menu com a tela atual em pílula

- **Status / data:** DECIDIDO, 2026-11-27 (dono, com imagem de referência: "quero que o sistema tenha esse estilo de layout, as opções que tenham botões referentes às coisas nesse estilo também"; "a questão da coloração iremos manter as que temos").
- **O que muda:** no menu, a tela atual vira uma pílula cheia no azul da marca, com brilho suave e um ponto branco no fim (no computador). O painel abre com saudação pela hora da loja ("Bom dia / Boa tarde / Boa noite, Bem-vindo, nome"), um cartão escuro com o nome da loja, as **Ações principais** em cartões grandes (Abrir ordem de serviço em azul; Nova venda em verde) e o **Acesso rápido** em cartões com ícone em quadro colorido (ver ordens, cadastrar cliente, peças e aparelhos, registrar despesa, relatórios), cada um só para quem tem a permissão. O botão principal das outras telas ganha o mesmo acabamento (degradê azul e brilho suave).
- **Cores:** as da identidade (D-35): azul da marca, ciano do sinal e as cores de estado (verde, âmbar). Os quadros dos ícones usam o tom forte fixo, com contraste nos dois temas. A imagem de referência serviu só de estilo: nada de nome, marca ou texto dela foi copiado.
- **Consequências:** `resources/css/painel.css`, `layout.css` (item ativo), `app.css` (`.principal`), `painel.blade.php`, ícones `estoque` e `cliente-novo`, `LayoutComposer` também no painel; PanelTest e as amostras de contraste do tema.spec.

## D-64 — Estilo de botão por função e nome completo no Bem-vindo

- **Status / data:** DECIDIDO, 2026-11-27 (dono: "pesquisar em no mínimo 10 sites e escolher os ideais para cada função (botão)"; "coloca o nome da pessoa que acessou ao lado do bem-vindo").
- **Botões:** pesquisa em 11 sistemas de design (`docs/research/BOTOES.md`). Cinco funções, cada uma com um estilo: principal (cheio, degradê azul), padrão (contorno), suave (tom claro da marca, para ferramentas e saídas), perigo (contorno vermelho, cheio só no toque, para toda ação destrutiva) e fantasma. Estados: desabilitado apagado e "enviando" com um aro girando no próprio botão, marcado pelo Livewire (`data-loading`), sem script novo. Tudo em `resources/css/botoes.css`; um teste lê as telas e exige o estilo perigo em todo botão destrutivo.
- **Bem-vindo:** o painel mostra o nome completo de quem entrou (espaços repetidos viram um).
- **Cores:** as da identidade (D-35).

## D-65 — Estilo do painel em todas as telas: cabeçalho com ícone e ícone em cada botão

- **Status / data:** DECIDIDO, 2026-11-27 (dono: "você só atualizou a parte do painel com botões, faltou as outras partes").
- **O que muda:** toda tela abre com o cabeçalho do painel: o ícone da seção num quadro azul ao lado do título (componente `x-titulo`). Os botões levam o ícone da função antes do rótulo: adicionar (cadastrar, criar, abrir, pôr no carrinho), salvar, confirmar (registrar, lançar, finalizar, confirmar, ativar), excluir (lixeira: excluir, remover, tirar, arquivar), bloquear (anular, estornar, recusar, revogar, encerrar, desativar, redefinir), câmera, baixar (baixar, exportar), páginas (setas), editar, enviar, entrar, ver em lista ou em quadro e iniciar. Enquanto o botão envia, o aro de "enviando" toma o lugar do ícone. As abas Vendas e Estoque ganham ícone e a pílula do menu.
- **Regras mantidas:** cores da identidade (D-35), funções de botão da D-64, ícones de um só conjunto (traço 1.8, decorativos, `aria-hidden`), o nome do botão continua sendo o texto. Um teste exige o cabeçalho em toda tela e o ícone nos botões de salvar, registrar, cadastrar, anular, excluir, remover e câmera.

## D-66 — Aba Garantias, termo de garantia do conserto e valor da peça opcional no balcão

- **Status / data:** DECIDIDO, 2026-11-27 (dono: "ter uma aba de garantias, pesquisar pelo número da ordem de serviço (ex: 123/26), nome do cliente ou modelo do aparelho"; "termo de garantia do conserto após finalizar a ordem de serviço", com um modelo de orçamento impresso; "coloque esse valor da peça como opcional").
- **Aba Garantias:** menu "Garantias" (permissão `warranty.view`, a mesma que já mostrava a garantia na OS). Lista as OS entregues com garantia (tabela `warranties`, lote 3.4), da entrega mais recente para a mais antiga, com a situação (vigente, vencida ou prazo a definir), a data da entrega, a garantia até e o termo. Pesquisa pelo protocolo ("123/26"), pelo cliente ou pelo aparelho, palavra por palavra ("maria a15", "samsung a15"); só números procuram o número da OS ou o telefone. O técnico vê só as das OS dele, como na lista de OS.
- **Termo de garantia do conserto:** PDF emitido depois da entrega da OS consertada (que é quando a garantia existe): dados e logotipo da loja (com a marca d'água da D-62), OS, entrega, garantia até, cliente, aparelho, defeito, itens do orçamento aprovado com o valor e a garantia de cada um, subtotal, desconto e total, o prazo (legal e contratual), as condições, o termo da loja gravado na entrega e as assinaturas. Botão no quadro de Garantia da OS e na aba Garantias. Como traz preços, só baixa quem vê os valores da OS (`service_order.view_values`); o técnico não. Sem garantia, outra loja ou OS fora da visão: 404. O modelo enviado pelo dono serviu só de leiaute; nenhum nome ou dado dele foi copiado.
- **Valor da peça opcional no balcão:** o campo é o valor cobrado do cliente pela peça, não o custo da loja (o custo fica no livro de custos, que o atendente não vê). Agora é opcional: em branco, a peça entra no orçamento por R$ 0,00, já dentro da mão de obra. Sem mão de obra, a peça precisa do valor. A tela diz isso abaixo do campo.
- **Consequências:** `SearchWarranties`, `Livewire\Warranty\Index`, `RepairWarrantyTermPdf`, `RepairWarrantyTermController`, `SafePdf` (o gerador comum dos dois termos), partes comuns do PDF em `pdf/partials`, ícone `garantia`; testes WarrantySearchTest, RepairWarrantyTermTest, CounterQuoteTest, varredura.spec e financeiro-relatorios.spec.

## D-67 — Pagamentos: maquininha com taxas e parcelas, Pix com QR do valor e troco no dinheiro

- **Status / data:** DECIDIDO, 2026-11-28; muda a D-21 (que deixava a v1 sem parcelamento, maquininha e taxa). Pedido do dono: no crédito, as parcelas com o juros da maquininha cadastrada, "exatamente como na máquina de cartão"; no Pix, o QR Code; no dinheiro, o valor recebido e o troco; um ícone no menu para cadastrar isso.
- **Taxas (escolha do dono):** a loja cadastra cada maquininha (empresa, modelo, apelido) com a taxa do débito e a de cada parcela do crédito (1x a 12x). Não há atualização automática: a taxa depende do plano da conta da loja e nenhuma empresa pesquisada publica a tabela do lojista por API (Ton/Stone: só a API da conta, sem as taxas de cartão; pesquisa de 2026-11-28). O sistema avisa para revisar a tabela depois de 30 dias. A maquininha da loja é a Ton com chip, sem impressora e com aproximação (T2); as taxas vêm do app da Ton da própria loja.
- **Conta igual à máquina:** quando o cliente paga o juros, o valor a digitar na máquina é preço ÷ (1 − taxa da parcela), arredondado para cima no centavo, para a loja receber o preço inteiro; as parcelas são o total dividido, com os centavos que sobram na primeira. Quando a loja paga o juros, o cliente paga o preço e o sistema mostra a taxa estimada e o líquido. Quem paga é escolhido na hora (escolha do dono).
- **Como grava (escolha do dono):** a venda e o pagamento ficam com o preço (é o que conta como faturamento, D-04); o acréscimo do cartão, a taxa estimada, a maquininha, as parcelas e quem pagou o juros ficam gravados ao lado, no comprovante e no relatório, sem inflar o faturamento nem passar do valor fixado na entrega da OS (D-17).
- **Quem vê (escolha do dono):** o atendente vê as parcelas e o total que o cliente paga; a taxa e o líquido da loja, só o administrador.
- **Pix (escolha do dono):** a loja cadastra a chave Pix, o nome e a cidade do recebedor (e pode enviar a imagem do QR da conta como reserva, com limite alto). Em cada venda o sistema gera um QR Code estático do Pix já com o valor (padrão BR Code do Banco Central), mais o "copia e cola". O QR estático não confirma o pagamento sozinho: o atendente confere no app do banco.
- **Dinheiro:** valor recebido e troco, calculados no servidor.
- **Onde vale (escolha do dono):** venda no balcão, carrinho e pagamento da OS. Menu "Pagamentos" para o cadastro (quem gerencia os dados da loja).
- **Implementação (2026-11-28):** tela `/loja/pagamentos` (menu "Pagamentos", permissão `store.settings.manage` e senha recente) com as maquininhas (`card_machines`, taxas em pontos-base, a de 1x obrigatória) e o Pix da loja (`store_settings.pix_key`, `pix_merchant_name`, `pix_merchant_city`; imagem de reserva PNG de até 1600 px, arquivo de até 25 MB). Conta em `InstallmentQuote` (centavos inteiros, sem `float`); BR Code em `PixBrCode`, conferido com o exemplo oficial do manual do Pix (CRC `1D3D`); QR desenhado por `bacon/bacon-qr-code` 3.1 (BSD-2). As três telas usam o mesmo bloco (`TakesPayment` e o partial `pagamento`); a Action refaz a conta com as taxas guardadas (`PaymentDetails`) e grava em `store_sales`, `store_checkouts` (o carrinho guarda no fechamento) e `payments` as colunas `card_machine_id`, `card_installments`, `card_fee_payer`, `card_surcharge`, `card_fee` e `cash_tendered`; `amount` continua o preço. Cartão sem maquininha escolhida grava como antes. Na auditoria, a chave Pix entra só pelo nome do campo (pode ser CPF ou telefone).
- **Tipo da chave Pix (2026-12-20):** o dono leu o QR com o app do banco e recebeu "Chave Pix vinculado ao QRCode não existe": o celular foi digitado sem +55 e o BR Code levava `88...` no lugar de `+5588...`. Agora a loja escolhe o tipo (CPF, CNPJ, celular, e-mail ou chave aleatória) e o sistema grava a chave no formato do diretório do Pix (`PixKey`): celular com DDD vira `+55DDDNÚMERO`, CPF e CNPJ (inclusive o alfanumérico) com dígitos conferidos e sem pontuação, e-mail e chave aleatória em minúsculas. Chave antiga fora do formato não gera QR (a venda mostra a imagem de reserva) e a tela pede para escolher o tipo e salvar de novo. O dono confirmou no banco que, com +55, o QR é reconhecido.
- **Comprovante e relatório (2026-11-28):** a lista de vendas do mês, o comprovante do termo de garantia (PDF) e a lista de pagamentos da OS mostram as parcelas, o total passado no cartão com o acréscimo e quem pagou a taxa, ou o valor recebido e o troco (`PaymentSummary`; a venda do carrinho lê o fechamento). A taxa estimada aparece só para quem vê relatórios. O relatório e o CSV ganharam o bloco "Cartão (maquininhas)": acréscimo pago pelos clientes e taxa estimada do período, fora do faturamento (pagamentos da OS, vendas não anuladas e fechamentos do carrinho com alguma linha não anulada; estorno não desconta o acréscimo).
- **QR conferido (2026-11-29):** lido por leitor de QR (campos e CRC) e pelo aplicativo do banco do dono, que mostrou o nome da loja e o valor (EV-D67c).

## D-68 — Lembrete de fechamento do mês no painel

- **Status / data:** DECIDIDO, 2026-11-28 (dono: "todo dia 1 do mês tenha um lembrete na tela principal, de fechamento de mês, para ser verificado as informações; com um x para fechar; ao lado do nome Painel").
- **Como funciona:** a partir do dia 1, quem vê relatórios vê ao lado do título "Painel" o lembrete "Fechamento do mês: confira as informações de <mês que acabou>", com o link para o relatório desse mês. O "x" fecha só para quem fechou e só naquele mês (tabela `month_close_dismissals`, por loja, com RLS, somente inserção); no mês seguinte volta. Se ninguém entrar no dia 1, o lembrete continua nos dias seguintes até ser fechado. O relatório passou a aceitar o mês pelo endereço (`?ano=2026&mes=11`).

## D-69 — Instalar o sistema pelo navegador

- **Status / data:** DECIDIDO, 2026-11-28 (dono: "gere um instalador para computador quando a pessoa quiser instalar"; escolheu "instalar pelo navegador" em vez de um programa .exe próprio).
- **Como funciona:** o sistema publica um manifesto de aplicativo (`/manifest.webmanifest`, com o nome do produto da config, D-12, início no painel, janela própria e ícones de 192 e 512 px, um de máscara). No Chrome ou no Edge aparece o ícone de instalar na barra de endereço; instalado, o sistema ganha ícone na área de trabalho e abre numa janela própria. O painel tem a explicação, recolhida. Sem service worker: não funciona sem internet (PWA offline continua fora do escopo); atualiza sozinho como o site. Critério do Chrome consultado em 2026-11-28: desde a versão 112 no computador, instalar pelo menu não exige service worker.
- **Consequências:** `WebManifestController`, rota pública sem dado de loja, ícones gerados de `public/favicon.svg` por `scripts/brand/icones-app.sh`; testes WebManifestTest e instalar.spec (o próprio Chromium confirma que dá para instalar).

## D-70 — Senha de desbloqueio do aparelho guardada protegida (muda a D-06)

- **Status / data:** DECIDIDO, 2026-11-28 (dono: "quando o cliente informa o desbloqueio, aparecer um campo para adicionar a senha de desbloqueio, porque posso esquecer"; escolheu "guardar protegida" depois de ver o risco).
- **Risco explicado ao dono:** a senha abre o celular do cliente (fotos, bancos, conversas); vazamento é dano grave ao cliente e à loja (LGPD, necessidade e segurança).
- **Como funciona:** campo opcional que aparece só quando o cliente informa o desbloqueio. A senha ou o padrão fica numa tabela própria, separada da OS, só criptografada com a chave da aplicação (nunca em texto puro, nunca em log, nunca na lista ou na busca). Só o técnico atribuído à OS e o administrador veem, tocando em "Ver senha", e cada visualização fica registrada na auditoria (quem e quando, sem a senha). A senha é apagada sozinha na entrega do aparelho e no cancelamento da OS.
- **Mudada pela D-71 (2026-11-29):** a senha não some mais na entrega; fica até o fim da garantia e sai pela eliminação automática.
- **D-06 continua para o resto:** nenhuma coluna de senha em `service_orders`, `customers` ou `store_settings` (o teste da D-06 segue valendo); a exceção é só a tabela própria, criptografada e temporária.

## D-71 — Confirmação do dono sobre garantia, LGPD e guarda; fotos e senha criptografadas até o fim da garantia

- **Status / data:** DECIDIDO, 2026-11-29. Dono: "a garantia começa quando é entregue o aparelho e a pessoa assina e recebe a garantia; LGPD para o cliente e também para a segurança do servidor do produto; guardar as fotos e senhas do dispositivo, criptografadas, até o final da garantia, e dados do cliente por 5 anos". É decisão do dono, não parecer de advogado; a validação jurídica continua recomendada antes do uso por outras lojas.
- **Garantia:** confirma a D-43. Começa na entrega, quando o cliente assina e recebe o termo (os dois termos em PDF têm a linha de assinatura; não há assinatura eletrônica no sistema).
- **LGPD:** confirma a D-44 nos dois lados: dados dos clientes (a loja é controladora, o Tecnocel é operador) e segurança do servidor do produto (o Tecnocel é controlador das contas e dos registros da plataforma). Prazos de incidente continuam os da D-44.
- **Dados do cliente:** 5 anos, como a D-44 (os primeiros vencem em novembro de 2031).
- **Fotos (muda a D-46):** gravadas criptografadas no disco (`AttachmentCipher`: cabeçalho com versão e AES-256 com MAC da chave da aplicação). Na OS entregue ficam até o fim da garantia, o que vier por último entre a legal e a da loja, **sem a folga de 30 dias e sem o mínimo de 120 dias** que a D-46 tinha. Sem garantia calculada e na OS cancelada continuam 120 dias (o dono não falou desses casos). Retorno em garantia aberto continua segurando as fotos da OS original. Fotos gravadas antes viram criptografadas pelo comando `php artisan attachments:encrypt` (com `--dry-run`; repetir não muda nada).
- **Senha de desbloqueio (muda a D-70):** continua criptografada na tabela própria, mas não some mais na entrega: fica até o fim da garantia (mesmo prazo das fotos) e sai pela eliminação automática (`retention:purge`); no cancelamento continua sendo apagada na hora. O técnico da OS e o administrador podem ver também depois da entrega (retorno em garantia), sempre com registro na auditoria.
- **Risco novo:** fotos, senhas, token do WhatsApp e TOTP dependem da `APP_KEY`. Perder ou trocar a chave sem `APP_PREVIOUS_KEYS` deixa tudo ilegível (BACKUP_RECOVERY.md).
- **Consequências:** migração `2026_12_09_100000` (o gatilho só apaga no cancelamento, função comum, sem SECURITY DEFINER); `AttachmentCipher`, `EncryptAttachmentsCommand`, `PhotoRetention` e `PurgeExpiredData` (contagem `unlocks`); testes AttachmentEncryptionTest, UnlockSecretTest e PurgeExpiredDataTest atualizados pela decisão.

## D-72 — Fiado e leitura do IMEI pela câmera

- **Status / data:** DECIDIDO, 2026-12-01. Dono: "no menu do lado esquerdo uma aba de fiado, com o nome e o valor que a pessoa deve e o que ela comprou; em vendas e OS a opção de colocar fiado, e pago uma parte e a outra fiado"; "chegou a 30 dias e o cliente não pagou, mandar uma notificação para o proprietário com um link, e depois de 15 em 15 dias"; "uma aba de pesquisa para encontrar a pessoa no fiado"; "onde tem IMEI, a câmera deve ler o código do IMEI, só em celular e tablet; acessórios e peças usam o código do produto". Amplia o escopo do AGENTS.md §3.
- **Escolhas do dono:** o fiado entra no faturamento **quando for recebido** (D-04, caixa); atendente e administrador vendem fiado e recebem; abater ou perdoar só quem faz ajuste financeiro (administrador), com senha recente e motivo; data combinada opcional, **sem juros nem multa**; **sem limite** por cliente, com aviso de quanto ele já deve e se está atrasado.
- **Venda e carrinho:** "Fiado" com o cliente obrigatório, o valor pago agora (pode ser zero) e a forma desse valor. A venda continua com o preço (`amount`); a parte fiada fica em `credit_amount` e abre a dívida do cliente. Tudo fiado: a venda fica sem forma de pagamento e aparece como "Fiado". O bloco de pagamento (maquininha, Pix, troco) usa só o valor pago agora. Anular venda com fiado só se nada da dívida foi recebido (a dívida fecha junto); linha de carrinho com fiado não se anula sozinha.
- **OS:** o "a receber" que já existe (D-17) é o fiado da OS: a entrega com saldo pode marcar "fiado" com data combinada. O pagamento continua pelo pagamento da OS (`RecordPayment`), sem caminho novo.
- **Aba Fiado (menu):** lista quem deve (venda, carrinho e OS), com nome, valor devido, o que comprou ou fez, desde quando e se está atrasado; pesquisa pelo nome; receber parte ou tudo; abater (admin). O termo de pesquisa não vai para o endereço da página (dado pessoal).
- **Aviso ao proprietário:** e-mail está fora do escopo e o WhatsApp está desligado (D-09), então o aviso é **no painel**, para o administrador, como o lembrete do mês (D-68): aos 30 dias do fiado aberto sem quitar e depois a cada 15 dias, com o link para o fiado do cliente; o "x" fecha até o próximo aviso.
- **Relatório:** linha "Recebido de fiado" no faturamento e "Fiado em aberto" fora dele; vendas do mês contam só o que foi pago na hora.
- **Implementação (2026-12-01):** migração `2026_12_10_100000` (`credit_amount` e forma de pagamento opcional em `store_sales` e `store_checkouts`, com CHECK; `customer_debts`, `customer_debt_receipts`, `customer_debt_writeoffs`, `service_order_credit_terms` e `debt_reminder_dismissals`, todas com RLS e somente inserção, menos o fechamento da dívida); domínio `app/Domain/Credit` (`CreditSplit`, abrir, receber, abater, fechar na anulação, marcar OS); leitura `CreditLedger` e aviso `CreditReminder` na camada Reports; tela `/fiado`. No carrinho, a parte fiada é repartida entre as linhas pelo valor (soma exata em centavos). Permissões reaproveitadas: `sale.record` vende fiado, `payment.record` vê a aba e recebe, `financial_adjustment.record` abate (com senha recente). Cliente com fiado em aberto não pode ser excluído (primeiro receber ou abater).
- **Histórico do fiado (dono, 2026-12-01: "procurar por período onde aparece o histórico"; "um histórico dentro do fiado, com o que ele comprou, o valor e a data, a data que ele abateu ou finalizou o pagamento"):** a aba filtra por situação (em aberto, pagos ou todos) e pelo período em que o fiado foi aberto (de/até), junto com a pesquisa pelo nome. Cada fiado tem "Ver histórico" com data e hora de cada passo: a compra (o que foi, total, pago na hora e o que ficou fiado), cada pagamento com a forma, cada abatimento com o motivo e a quitação; no fiado da OS, a entrega com o valor cobrado, cada abatimento ou acréscimo feito na OS depois da entrega (com o motivo) e os pagamentos e estornos (`CreditTimeline`); a OS quitada só por abatimento tem a data do abatimento como data de quitação. O fiado quitado aparece com o selo "Quitado" e o valor.
- **IMEI:** botão "Ler o IMEI pela câmera" nos campos de IMEI (venda e cadastro de aparelho no estoque e na OS), só para celular e tablet; lê vários códigos da caixa e aceita só 15 dígitos com o dígito verificador (Luhn) certo. Peças e acessórios continuam com o código de barras do produto.

## D-73 — Endereço opcional do cliente

- **Pedido do dono (2026-12-02):** "na hora de cadastrar o cliente, bom ter um campo de endereço até mesmo porque a informação pode ser útil em um fiado".
- **Decisão:** o cadastro ganha um campo de endereço **opcional**, em texto livre de 3 a 300 caracteres (rua, número, bairro e ponto de referência), em `customers.address`. A finalidade é o contato e a cobrança do fiado. Isso muda a minimização da REQ-025 só neste campo; CPF continua fora do cadastro.
- **Onde aparece:** no cadastro e na edição do cliente, na ficha ("Endereço: ... / não informado") e na aba Fiado, embaixo do nome de quem deve.
- **Privacidade:** a auditoria registra só que o campo mudou, sem o endereço (`nameOnlyFields`). A exclusão do cliente apaga o endereço junto com os outros dados pessoais, e a retenção de 5 anos da D-71 vale também para ele.
- **Implementação:** migração `2026_12_11_100000`, `CustomerData`, `CreateCustomer`, `UpdateCustomer`, `DeleteCustomer`, `CreditLedger` e as telas; testes em `CustomerAddressTest` e no `fiado.spec`.

## D-74 — Toda venda pelo carrinho

- **Pedido do dono (2026-12-02):** "quero ter a opção de fazer vendas ao mesmo tempo para o mesmo cliente, como: ele comprou um celular, depois quer comprar uma capinha e um pendrive [...] fazer essas vendas de uma vez só, como um carrinho". Escolha do dono entre as opções apresentadas: "Tudo pelo carrinho".
- **Decisão:** a tela Vendas deixa de ter o botão "Registrar venda" de um item só. O formulário do item (da lista do estoque, avulso, ou aparelho digitado com marca, modelo, estado e IMEI) passa a "Adicionar ao carrinho", junto com a leitura do código de barras da D-53. O carrinho fecha tudo de uma vez, com um pagamento só (Pix, cartão com parcelas, dinheiro com troco ou fiado com parte paga).
- **Regras:** o item avulso segue a mesma regra da venda de um item (`LooseSaleLine`, usada também por `RecordStoreSale`). O IMEI de aparelho que está no estoque é recusado no avulso, e o mesmo IMEI duas vezes no carrinho é recusado. Tudo é conferido de novo no servidor ao finalizar, e a venda é tudo ou nada. Cada item continua sendo uma linha de `store_sales` ligada ao fechamento (`store_checkouts`): relatório, anulação e baixa do estoque não mudam. Sai um termo de garantia por celular ou tablet, e o cliente é obrigatório quando há termo. O fiado vira uma dívida só para o carrinho, com todos os itens.
- **Sem migração:** as tabelas da D-53, D-67 e D-72 já comportam a linha avulsa (`stock_item_id` nulo).
- **Fora:** desconto no total do carrinho (o preço continua ajustável por item) e guardar o carrinho se a página recarregar.
- **Implementação:** `LooseSaleLine`, `CheckoutCart` (linhas do estoque e avulsas), `Cart` com `CartItemForm`, e `Sales` só com a lista do mês e a anulação. Testes em `MixedCartTest` e `carrinho.spec`; os testes de tela da venda de um item passaram para o carrinho.

## D-75 — Carrinho guardado até finalizar ou desistir

- **Pedido do dono (2026-12-03):** "se colocar os produtos no carrinho e sair, os produtos são apagados [...] quero que sempre fique salvo até finalizar a venda ou desistir, com a opção de remover o item que quiser antes de finalizar".
- **Decisão:** os itens do carrinho e a chave contra venda dupla ficam na sessão do usuário (`#[Session]` do Livewire), não só na tela. Sair da tela Vendas, recarregar, abrir outra aba ou fechar o navegador mantém o carrinho. Ele só esvazia ao finalizar a venda ou no botão novo "Desistir da venda" (com confirmação), que também limpa o cliente e o pagamento. O botão "Tirar" de cada item já existia e a remoção também fica guardada.
- **Duas abas:** como a chave fica na sessão, duas abas com o mesmo carrinho finalizam a venda uma vez só (a `CheckoutCart` devolve o mesmo fechamento para a mesma chave).
- **Limites:** a sessão é do banco, dura 120 minutos sem uso e não fecha com o navegador. O carrinho se perde ao sair da conta (o logout invalida a sessão), após 2 horas parado e não aparece em outro aparelho. Guardar além disso pediria uma tabela própria com RLS e nova decisão.
- **Segurança:** a sessão é de cada usuário logado; o servidor continua conferindo estoque, preço e loja de cada linha ao finalizar. Sem migração.
- **Implementação:** `Cart` (`#[Session]` em `lines` e `requestKey`, `abandon()`), botão em `cart.blade.php`. Testes em `CartPersistenceTest` e `carrinho.spec`.

## D-76 — Campo da senha de desbloqueio sempre na entrada da OS

- **Status / data:** IMPLEMENTADO, 2026-12-07.
- **Pedido do dono:** "na hora de fazer a entrada da OS, não tem a opção para colocar a senha do aparelho"; tipos citados: numérica, padrão e alfabética. Perguntado, escolheu "mostrar sempre" e "só mostrar sempre" (um campo só para os três tipos, sem botões de tipo).
- **Decisão:** o campo da senha fica sempre visível na entrada da OS, logo abaixo das opções de desbloqueio, com o rótulo "Senha de desbloqueio: numérica, padrão ou letras (opcional)" e a dica de que o padrão usa os pontos de 1 a 9. Escrever nele já marca "Cliente informou o desbloqueio" (na tela, ao sair do campo, e de novo no servidor ao salvar). Escolher "Não informado" ou "Aparelho entregue desbloqueado" apaga o que foi escrito, como antes.
- **Muda a D-70** só na visibilidade do campo. Continua igual: tabela própria criptografada, vista só pelo técnico da OS e pelo administrador com registro na auditoria, apagada no cancelamento e no fim da garantia (D-71); sem `type="password"` e sem coluna de senha na OS (teste da D-06).
- **Implementação:** `Form` (`updatedUnlockCode` e marcação no `save`), `form.blade.php`. Testes em `UnlockSecretTest`, `IntakeFormTest` e `desbloqueio.spec`. Sem migração.

## D-77 — Entrega com hora marcada e aviso 60 minutos antes

- **Status / data:** IMPLEMENTADO, 2026-12-10.
- **Pedido do dono:** "eu quero que na parte de entrega agendada avise antes do horario chegar marcado, um lembre uns 60 min. quero algo que chame a atenção"; e "deixa uma opção para marcar se quer o aviso com som ou sem som".
- **Decisão:** a entrada da OS ganha "Entrega combinada" (dia e hora, opcionais), à vista, no lugar do "Prazo previsto". Na OS aberta dá para marcar, remarcar ou desmarcar, por quem abre OS; cada mudança entra no histórico (`delivery_scheduled`).
- **Aviso:** faixa no topo de todas as telas de quem vê ordens: laranja a partir de 60 minutos, vermelha e pulsando a partir de 15 e quando atrasa; diz se o aparelho ainda não está pronto. No celular mostra uma entrega por vez e quantas mais há. O título da aba mostra a contagem e, no quadro, o cartão sobe para o topo da coluna.
- **Som:** toca uma vez aos 60 e uma vez aos 15 minutos. A caixa "com som" fica na tela de Ordens e na faixa; a escolha vale para o aparelho. "Estou ciente" encolhe a faixa só naquele aparelho e usuário.
- **Só o dia, sem hora:** não dispara o aviso. A hora usa a coluna `expected_at`, que já existia: só o dia fica 23:59:59; com hora, os segundos são 00 (`DeliverySlot`).
- **Limites:** só avisa com o sistema aberto. O navegador segura o som até o primeiro toque na página. A tela parada há mais de 5 minutos não consulta o servidor, para não anular a saída por inatividade de 120 minutos; nesse caso, uma entrega marcada em outro aparelho só aparece quando a tela for usada.
- **Técnico:** recebe só o aviso das OS dele. Nenhuma loja vê a entrega de outra.
- **Migração:** `2026_12_10_100000` só amplia a lista de tipos de evento da OS.

## D-78 — Estorno de recebimento de fiado

- **Status / data:** IMPLEMENTADO, 2026-12-10.
- **Pedido do dono:** "vamos corrigir os itens médios" (auditoria de 2026-12-10, item 10: recebimento de fiado lançado errado não tinha como desfazer).
- **Decisão:** vale a regra do estorno de pagamento da OS: só o administrador, com senha recente e motivo. Estorna o recebimento inteiro, uma vez só; recebimento parcial errado é estornado e lançado de novo.
- **Dinheiro:** sai do faturamento na data do estorno. O mês em que o recebimento foi lançado não muda (D-04). O acréscimo e a taxa do cartão continuam no relatório, como no estorno da OS.
- **Dívida:** o valor volta para o fiado e a dívida quitada reabre. A venda que já teve recebimento continua sem anulação, mesmo com ele estornado.
- **Onde:** aba Fiado, "Ver histórico", botão "Estornar" ao lado do recebimento. A Auditoria ganhou "Fiado recebido", "Fiado estornado" e "Fiado abatido", sem o nome do cliente. Estorno alto entra no alerta de estorno (D-32).
- **Migração:** `2026_12_12_100000`, livro novo `customer_debt_receipt_reversals`.

## D-79 — Master único com escolha do sistema

- **Status / data:** DECIDIDO, 2026-12-17. Não implementado.
- **Pedido do dono (2026-12-17):** um só Master, o que já existe para os restaurantes (`SaaS Restaurante\Master`), com a escolha do sistema depois do login, para ver os clientes e fazer manutenção. Plano: `docs/plan/MASTER_LOJAS.md`; contrato: `docs/PLATFORM_API.md`; lacuna G-33.
- **Decisão:** o Tecnocel passa a ser administrado pelo Master: cadastro de lojas, suspensão, reativação, MFA perdido, saúde, cobrança e suporte. Depois do login, o Master mostra os sistemas (Comandiva, Tecnocel e futuros) e cada um abre a sua área.
- **Muda:** a D-13 e a D-23 (administração só por artisan, sem painel nem `platform_admins`): o painel web e as contas de administrador ficam no Master, fora do Tecnocel. Os comandos `platform:*` continuam como caminho de emergência no servidor. A D-07 muda pela D-81 e pela D-82.
- **Escopo:** "painel web da plataforma" e "cobrança de planos" saem da lista de fora do escopo do AGENTS.md, só na forma descrita aqui e na D-84.

## D-80 — Cada loja é um cliente do Master; um banco mantido

- **Status / data:** DECIDIDO, 2026-12-17. Não implementado.
- **Decisão:** o modelo de dados do Tecnocel não muda: um banco, lojas isoladas por `store_id` e RLS forçada (D-01, D-08). No Master, cada loja é um cliente com `systemKey = tecnocel` e chave de API própria; todas as lojas usam o mesmo endereço do Tecnocel. O Tecnocel guarda a chave de cada loja cifrada com a APP_KEY.
- **Cadastro:** o Master chama `POST /platform/stores` no Tecnocel, assinado com HMAC-SHA256 (data, número único, validade de 60 s, segredo só nos dois `.env`). O Tecnocel cria loja, configurações e o primeiro administrador numa transação, com o papel de banco novo `tecnocel_platform` (não lê OS, clientes, pagamentos nem anexos). A senha temporária volta uma vez e o Master mostra uma vez; o primeiro acesso exige troca de senha e MFA (como na D-13). Repetir o pedido não duplica.
- **Alternativa descartada:** uma instalação por loja, como os restaurantes (memória da VPS e manutenção multiplicadas por loja).

## D-81 — Modo Suporte

- **Status / data:** DECIDIDO, 2026-12-17. Não implementado.
- **Decisão:** o dono entra numa loja pelo Master sem a loja dar permissão antes. Segue o protocolo do Master (link de uso único válido por 3 min, `support.redeem`, `support.checkSession` com 15 s de cache e queda se o Master não responder, `support.logWrite` antes de cada escrita, `support.end`). A sessão de suporte é própria, não usa a conta de ninguém da loja, dura o que o Master definir e mostra a faixa "Suporte Tecnocel ativo" em todas as telas.
- **O que o suporte faz:** vê e corrige cadastros. Não altera OS: na OS o dono orienta e o cliente faz. Bloqueados: usuários e permissões, estornos, apagar ou exportar clientes, cobrança e WhatsApp. O bloqueio fica nas Policies do servidor, não só na tela. O modo leitura do Master também é respeitado.
- **Registro:** entrada, saída e cada alteração na Auditoria da loja, com o e-mail de quem do suporte fez, além da auditoria do Master.
- **Muda:** a D-07 (operador sem acesso a dados de clientes), dentro dos limites da D-82.
- **LGPD:** a loja é a controladora e o Tecnocel o operador; o contrato com a loja e a política de privacidade precisam prever o acesso de suporte. Texto jurídico com o dono.

## D-82 — Áreas fechadas ao suporte até a loja liberar

- **Status / data:** DECIDIDO, 2026-12-17. Não implementado.
- **Decisão:** em sessão de suporte, ficam fechados o financeiro (caixa, vendas, pagamentos, fiado, despesas e relatórios de dinheiro), os dados dos clientes (nome e telefone aparecem mascarados nas telas abertas) e as configurações da loja (empresa, Pix, maquininhas, WhatsApp e garantia).
- **Liberação:** o administrador da loja, no próprio aparelho, vê "O suporte está conectado" e libera cada área com a própria senha. A liberação vale só até o fim daquela sessão de suporte, pode ser desfeita a qualquer momento e é só de leitura: quem altera é o cliente, acompanhando.

## D-83 — Equipe do Master por sistema e segundo passo obrigatório

- **Status / data:** DECIDIDO, 2026-12-17. Não implementado.
- **Decisão:** no Master, cada membro da equipe tem acesso só aos sistemas marcados; o dono vê todos. Para entrar na área do Tecnocel, o segundo passo atual do Master (pergunta e código de 4 dígitos) é obrigatório.
- **Risco aceito pelo dono:** esse segundo passo é mais fraco que um aplicativo autenticador. Compensações: subdomínio privado do Master, limite de tentativas, D-82, OS só leitura, alerta no Telegram a cada entrada de suporte e registro na Auditoria da loja.

## D-84 — Mensalidade por loja

- **Status / data:** DECIDIDO, 2026-12-17. Não implementado.
- **Decisão:** o Master define o valor da mensalidade de cada loja (próprio por loja, sobre um plano único "Tecnocel" com todos os recursos) e cobra pelo Mercado Pago, com a mesma assinatura e os mesmos estados dos restaurantes. O Tecnocel busca a licença de cada loja a cada 5 min, guarda o último resultado e segue funcionando com ele se o Master cair (fail-open). Assinatura encerrada, cancelada ou suspensa bloqueia a loja, menos a tela "Sua mensalidade", que o administrador da loja vê com valor, vencimento, situação e link de pagamento. A suspensão por falta de pagamento é feita pelo dono no Master.
- **Dinheiro:** o valor fica no Master; no Tecnocel, só exibição, com a classe `Money`, sem `float`.
- **Fora:** planos com recursos diferentes, nota fiscal e e-mail de cobrança.

## D-85 — Regras do Modo Suporte no Tecnocel (respostas do dono para a fase 4)

- **Status / data:** DECIDIDO, 2026-12-19. Não implementado.
- **O que o suporte corrige:** com o Master em "alteração", o suporte corrige o cadastro dos produtos do estoque e lança ajuste de quantidade, que fica no livro de movimentos com o e-mail de quem fez. O resto segue a D-81: OS só leitura; usuários, estornos, apagar ou exportar clientes, cobrança e WhatsApp bloqueados.
- **Liberação (D-82):** uma área por vez (Financeiro, Dados dos clientes, Configurações); cada uma pede a senha do administrador e pode ser desfeita sozinha.
- **Máscara:** nome com as iniciais de cada palavra ("Ma*** S***"); telefone com DDD e os dois últimos dígitos ("(85) *****-**12").
- **Aviso na loja:** faixa "O suporte está conectado" no topo de todas as telas do administrador, atualizada a cada 30 s pela consulta leve da D-77; o botão abre a tela de liberação.

## D-86 — Teste grátis, atraso e bloqueio da loja do Tecnocel (respostas do dono para a fase 5)

- **Status / data:** DECIDIDO, 2026-12-19. Implementado em 2026-12-19 (T-22; commit local 2bd9ddd; a pausa do WhatsApp no commit local 2e24fc5). Fecha a G-34 e a G-35.
- **Teste grátis:** 7 dias contados do cadastro da loja no Master (não da entrega, como no Comandiva). "Reenviar cadastro" não reinicia o teste.
- **Atraso:** a loja com mensalidade recusada fica 5 dias em aviso (o mesmo prazo do Master para o Comandiva) e depois é bloqueada.
- **Loja bloqueada:** o administrador vê "Sua mensalidade" para pagar e consegue consultar as ordens de serviço só para leitura, para devolver os aparelhos. Não cria nem altera nada.
- **Pagamento de teste:** o dono cria as credenciais de teste do Mercado Pago e as coloca no `.env` do Master. A credencial que está hoje no `.env` local do Master é de produção (dono, 2026-12-19) e fica em branco em todo teste local; credencial de produção nunca é usada nos testes; até lá, o Mercado Pago é simulado.
- **Promoção:** a loja do Tecnocel paga o valor cheio definido para ela desde a primeira mensalidade, sem os 20% de lançamento do Comandiva.
- **Suporte em loja bloqueada:** entra, mas só lê; nada é gravado enquanto a loja estiver bloqueada, mesmo com o Master em "alteração".
- **Pagamento abandonado no teste:** a loja em teste que abre o pagamento e desiste continua usando até o fim dos 7 dias. Vale só para o Tecnocel; o Comandiva fica como está.
- **Avisos automáticos do WhatsApp (dono, 2026-12-19, fecha a G-35):** param enquanto a loja estiver bloqueada. As tarefas de pós-venda ficam pendentes e saem depois do pagamento, se ainda passarem na checagem de envio (consentimento, recurso ligado, modelo aprovado).

## D-87 — Logo da loja no primeiro acesso e em todo lugar onde há logo

- **Status / data:** DECIDIDO, 2026-12-19. Implementado e testado (EV-D87), sem commit.
- **Pedido do dono:** "quando a pessoa acessar o sistema a primeira vez ela tem que ter a opção de poder trocar a logo marca que tbm deve trocar automaticamente no termo de garantia, como a marca dagua". Respostas: tela depois do 1º login; "sempre que mudar a logo marca deve ser adapta a ela onde tiver qualquer logo, quer esposta da forma original como marca d'agua."
- **Decisão:** o administrador que ainda não viu a tela (`users.logo_prompt_seen_at` vazio), e que pode mexer nos dados da loja, é levado do painel uma vez para "Logo da sua loja" (`/loja/primeira-logo`), com o envio da logo e a prévia do termo (cabeçalho e marca d'água). "Agora não" ou "Continuar" grava que ele viu; enviar a logo também grava. Suporte e loja bloqueada nunca são levados. Revê em parte a D-37 (depois do login, o painel): só no primeiro acesso do administrador.
- **Onde a logo aparece:** no topo do sistema (rota `/loja/logo`, só a da loja do usuário, com cache privado por versão) e no termo de garantia (cabeçalho e marca d'água, D-57/D-60/D-62). Sem logo da loja, fica a do sistema (D-36). A tela de login continua com a logo do sistema, porque ainda não há loja antes de entrar.
- **Fora, a decidir:** ícone da aba (favicon) e ícone do app instalado, que pedem imagem quadrada e ficam em cache no aparelho.
- **Observação de teste:** retirar a checagem de loja bloqueada em `LogoPrompt` não quebra teste, porque `User::permissions()` já tira a permissão dos dados da loja quando ela está bloqueada; a checagem fica como defesa a mais.
- **Adendo (2026-12-20), instalação de apresentação:** o dono pediu que só o Tecnocel de apresentação e treinamento (tecnocel.mmsystem.tech) não peça a logo, mantendo a logo atual dele; as lojas dos clientes continuam pedindo. Chave `tecnocel.logo_prompt` (`TECNOCEL_LOGO_PROMPT`, padrão ligada); só o `.env` da VPS de apresentação recebe `TECNOCEL_LOGO_PROMPT=false`.

## D-88 — Valor da mensalidade no próprio cadastro da loja no Master

- **Status / data:** DECIDIDO, 2026-12-19. Implementado e testado no Master local (sem commit e sem publicação).
- **Pedido do dono:** ao criar uma loja, o Master pedia um plano e não havia como criar plano do Tecnocel; ele quer "o plano de cobrança ... dentro do proprio cadastro da loja onde eu irei escolher o valor e depois de criado a loja quero poder alterar o plano com o tempo."
- **Decisão:** o cadastro "Nova loja" pede o valor da mensalidade no lugar do plano (zero aceito, ver abaixo). Toda loja usa o plano base "Tecnocel (valor por loja)" (chave `tecnocel`, preço 0), criado sozinho no primeiro cadastro; o valor de cada loja fica em `monthlyPriceCents` (D-84) e muda depois em "Mensalidade desta loja". Plano sem preço não aceita voltar ao preço do plano: o valor é obrigatório. O MRR do painel soma o valor de cada loja. Se já existir um plano `tecnocel` com preço, ele é usado e o valor da loja continua valendo sobre ele.
- **Valor zero (2026-12-20):** o dono pediu "quero que tenha a possibilidade de 0 se acontecer algum problema e no mes eu nao quiser cobrar nada" e "se for zero nao precisa cobrar assim a loja não corre o risco de ser bloqueada". O mínimo de R$ 1,00 caiu: o valor aceita 0,00, só em loja do Tecnocel (o Comandiva segue igual). Com 0 a loja fica "sem cobrança": nunca é bloqueada por pagamento (a regra olha o valor da loja, não a situação), não tem pagamento a autorizar e o Master nunca manda valor 0 ao Mercado Pago; se havia cobrança automática ligada, ela é cancelada no Mercado Pago ao pôr 0 (se o Mercado Pago recusar, o valor não muda). Ao sair do zero para um valor, a loja ganha 7 dias para pagar (volta ao período de teste até o fim do prazo), resposta do dono "Ganha 7 dias para pagar". No Tecnocel, "Sua mensalidade" mostra "Sem cobrança", sem o botão de pagar, e o botão recusa sem chamar o Master.

## D-89 — Foto opcional nos itens do estoque

- **Status / data:** DECIDIDO, 2026-12-19. Implementado e testado localmente.
- **Pedido do dono:** "quero ter a opção de poder se eu quiser Colocar foto nos produtos, celulares, tablets, carregadores e assim por diante… e sempre que eu fizesse a pesquise do produto ou quando estivesse fazendo a venda que eu escolher o produto aparecer a foto do produto adicionada". Respostas: uma foto por item; administrador e atendente; na lista e busca do estoque, na venda ao escolher e na leitura do código; até 10 MB.
- **Decisão:** cada item do estoque pode ter uma foto, posta, trocada ou tirada na tela do item por quem tem `stock.record` (administrador e atendente). A imagem passa pela mesma validação e recodificação das fotos da OS (tipo real, sem EXIF), com até 10 MB, é reduzida a 800 px no maior lado e fica no disco de anexos em `stock-photos/{loja}/{item}.jpg`. A coluna `stock_items.photo_version` guarda só a versão (nula = sem foto), liberada ao `tecnocel_app` coluna a coluna como as outras (D-50). A troca e a retirada vão para a auditoria.
- **Onde aparece:** na tela do item; miniatura na lista e na busca do estoque; na venda, a foto do item escolhido e a miniatura em cada linha do carrinho (inclusive a que entra pela leitura do código). A foto sai pela rota protegida `/estoque/{item}/foto`, só da loja da sessão (outra loja ou sem foto: 404), com cache privado e endereço com a versão. Não sai no termo de venda nem no de garantia.
- **Suporte (D-85):** não põe nem tira foto; as ações ficam fora da lista de escrita do suporte.
- **Adendo, 2026-12-20 (dono: "não deu a opção de adicionar a imagem" no cadastro, "independente de ser celular, acessório ou outros"):** o cadastro do item (peça, acessório e aparelho) já tem o campo "Foto do item (opcional)". A foto é gravada logo depois do item, pela mesma Action da tela do item (mesma validação, recodificação, limite de 10 MB e auditoria). Se a imagem for recusada, o item fica cadastrado sem foto e o aviso diz para escolher outra na tela do item.

## D-90 — Marca do Tecnocel nas telas de entrada e abertura ao entrar

- **Status / data:** DECIDIDO, 2026-12-20. Implementado e testado localmente.
- **Pedido do dono:** usar a imagem nova da marca (fundo azul-marinho com circuitos, quatro barras subindo e "TECNOCEL / SISTEMA DE GESTÃO") no fundo do login e do código de 2 fatores, "adaptando a imagem a toda a página sem atrapalhar onde irão ser escritas as informações"; "esse será a logo marca do sistema". Depois de confirmar o acesso, "durante 3 segundos deve ficar aparecendo só a logo antes de abrir o sistema". "A logo inicial ela nunca irá mudar, pois é a identidade do sistema; só será mudada a que estará dentro do sistema, que será a da própria loja."
- **Escolhas do dono:** layout "B — Tela inteira" (imagem em toda a tela, centro escurecido e cartão sólido com a logo e o formulário), símbolo também no ícone da aba e no topo do sistema sem logo da loja, sem marca d'água, transição "2 — Circuito ligando" em todo acesso.
- **Telas de entrada:** login, código de 2 fatores e troca obrigatória de senha (`@section('entrada')`) ficam sem a barra do sistema, sempre escuras nos dois temas; a troca de senha ganhou o botão "Sair" no próprio cartão.
- **Abertura:** só na primeira tela do sistema depois de entrar (pela senha, ou pelo código quando há 2 fatores). O evento de login marca a sessão (`MarkLoginOpening`) e o layout consome a marca uma vez; código errado não abre, navegar não abre, o usuário Suporte não vê. Na troca obrigatória de senha a marca espera a primeira tela do sistema. Circuitos se desenham até o centro (1,1 s), a logo acende, fica parada cerca de 3 s e o painel se abre em círculo a partir do centro (4,2 s a 5,0 s). Toque, clique ou tecla pula. Com "reduzir movimento" do aparelho, a logo aparece parada e some em 1,3 s, sem traços nem círculo. Só visual (`aria-hidden`), sem script nem estilo inline (CSP).
- **Arquivos da marca:** `public/brand/fundo-768.webp` e `fundo-1536.webp` (fundo), `marca-completa.webp` (logo do cartão), `abertura/marca-acesa.webp` (logo acesa da abertura), `logo.png` (topo; substitui `logo.svg` e `logo-completa.svg`), `favicon.svg` (símbolo redesenhado em vetor), `favicon.ico`, `apple-touch-icon.png` e os ícones do manifesto.
- **Abertura mais leve (2026-12-20):** o dono notou "uma pequena travada" ao abrir. As quatro barras e o nome com brilho animado (filtro de sombra em cada peça) viraram uma imagem só com o brilho já desenhado (`abertura/marca-acesa.webp`, 65 KB), que entra só com opacidade e escala; a imagem é pré-carregada no `<head>`, a abertura é o primeiro elemento da página (a tela já nasce escura) e, ao confirmar o código, a tela de entrada escurece antes de trocar de página. Mesmo visual; as imagens antigas das barras e do nome saíram.
- **Fora desta decisão:** a logo padrão do termo de garantia (`resources/brand/logo-termo.jpg`, D-62) continua a antiga até o dono decidir.
- **Adendo, 2026-12-21 (dono: no celular instalado a abertura "está passando como um corte seco"; no computador ok):** em 375 px a abertura funciona quando a logo já está carregada; no aparelho não foi possível reproduzir. Duas causas prováveis, as duas tratadas: (1) a logo chegando depois da página pela rede do celular, e a abertura passava só com o fundo escuro: agora ela espera parada até a imagem carregar, no máximo 3 s (classe `esperando`, `entrada.js`); (2) o celular com "remover animações" ou economia de bateria (`prefers-reduced-motion`), em que a logo ficava 1 s: agora acende e apaga só por opacidade e fica cerca de 2,5 s.

## D-91 — Um Tecnocel só para todos os clientes, no endereço atual

- **Status / data:** DECIDIDO, 2026-12-22. Ligação com o Master ainda não configurada na VPS (precisa do sim do dono).
- **Pedido do dono:** "é só deixar o próprio TecnoCel, cada empresa, cada cliente meu vai entrar com o seu login, sua senha ... ele vai ser um sistema que vai ser único, mas com acessos diferentes, com informações diferentes, de acordo com o login da pessoa."
- **Decisão:** as lojas dos clientes usam a mesma instalação e o mesmo endereço (tecnocel.mmsystem.tech), isoladas por `store_id` e RLS (D-01, D-08, D-80). A loja de apresentação do dono continua nela, sem cobrança. Alternativa descartada: endereço separado para os clientes.
- **Muda:** a VPS deixa de ser só apresentação quando o primeiro cliente entrar; daí em diante é produção (backup antes de publicar, sem teste em cima de dado de cliente).
- **Falta:** `SAAS_CORE_URL`, `TECNOCEL_PROVISION_SECRET` e `SUPPORT_SESSION_SECRET` no Tecnocel; endereço do Tecnocel e o mesmo segredo no Master; a tela da logo no primeiro acesso (D-87) passou a valer por loja: `TECNOCEL_LOGO_PROMPT_SKIP_STORES` lista as que pulam (só a de apresentação) e substitui `TECNOCEL_LOGO_PROMPT`.

## D-92 — Excluir usuário da loja

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "quero poder excluir um usuario não tenho essa permissão, como admin e master quero poder ter esse poder").
- **Decisão:** o administrador da loja (`users.manage`, com senha recente) exclui um usuário na tela Usuários, sem volta. Ele sai da lista, perde papéis, senha e segundo fator, as sessões caem e o e-mail fica livre. "Desativar" continua para afastar por um tempo.
- **O que fica:** a linha e o nome, porque OS, vendas e auditoria apontam para quem fez; situação `deleted` e e-mail `excluido-<id>@excluido.invalid`. A exclusão entra na Auditoria (`user_deleted`).
- **Limites:** ninguém exclui a si mesmo; a loja nunca fica sem administrador ativo; usuário de outra loja não existe para o administrador; o suporte (D-81) continua sem mexer em usuários.

## D-93 — Impressora direta no termo de garantia e sugestões de pesquisa em lista

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "em vez de ter a opção de baixar e depois imprimir. coloque a imagem pequena da impressora que é so clicar e imprimir" e "quando for pesquisar e sugerir as opções em vez de aparecer como botão aparecer como lista").
- **Termo de garantia:** no carrinho, na venda, na OS e na aba Garantias, o "Baixar" vira um ícone de impressora. No computador abre direto a janela de impressão (quadro escondido); no celular, o menu de compartilhar do aparelho, que tem "Imprimir". Se nada disso funcionar, o PDF abre como antes.
- **Segurança:** só a resposta em PDF das duas rotas do termo passa a aceitar quadro do próprio sistema (`X-Frame-Options: SAMEORIGIN`, `frame-ancestors 'self'`); todo o resto continua `DENY`.
- **Sugestões em lista:** modelos de aparelho, cliente da venda e cliente ao abrir a OS aparecem numa caixa só, uma linha por opção.

## D-94 — Todo administrador tem todas as funções da loja

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "todo administrador deve ter todas as funções existentes liberadas para ele").
- **O que faltava:** o administrador já tinha todas as permissões; só não podia ser o técnico responsável de uma OS, e o orçamento exige um. Agora ele aparece na lista de técnicos e pode ser atribuído, inclusive a si mesmo.
- **Alcance:** vale para todo administrador, novo ou já existente, sem mudar papéis no banco. Atendente continua fora. Responde a G-36.

## D-95 — Excluir uma loja de vez, pelo Master

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "crie essa opção dentro do master e antes de excluir pergunte 2x para confirmar e solicite a senha", a senha "do próprio master").
- **No Master:** botão "Excluir loja" no detalhe, só para conta owner: duas confirmações e a senha da própria conta, com 5 tentativas a cada 10 minutos. Vale só para lojas do Tecnocel.
- **O que some:** no Tecnocel, tudo da loja (usuários, clientes, OS, vendas, estoque, dinheiro, auditoria, sessões e arquivos); no Master, o cliente, a assinatura e as cobranças. A cobrança no Mercado Pago é cancelada antes.
- **O que fica:** o registro da exclusão nos dois lados (quem, quando, total pago), o histórico de situação da assinatura no Master (o banco proíbe apagá-lo) e as cópias de segurança, até vencerem.
- **Limite:** loja sem ligação com o Master (a de apresentação) não pode ser excluída por aqui. Detalhe técnico em T-23.

## D-96 — Mesmo e-mail de login em mais de uma loja só com liberação do Master

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "não autorize ter dois emails cadastrados em lojas diferentes, a não ser que o master libere [...] porque um dono pode ter mais de uma loja"). Altera a consequência da D-01 "e-mail único globalmente; sem seletor de loja".
- **Regra:** o e-mail continua recusado em outra loja. Uma conta owner do Master libera um e-mail para uma loja: no cadastro da loja, no reenvio ou no detalhe dela.
- **Como fica:** um usuário por loja, com senha, verificação em duas etapas, papéis e dados próprios. Se a mesma senha servir em mais de uma loja, o login pergunta em qual entrar, depois da senha e antes da verificação.
- **Limite:** não há troca de loja com a sessão aberta; é sair e entrar. Detalhe técnico em T-24.

## D-97 — Código do aplicativo obrigatório no login do Master

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "exigir também a senha de 2 fatores para ter mais segurança"). Completa a D-83 e encerra o risco aceito nela.
- **Regra:** o login do Master pede a senha, a pergunta com os 4 números (quando cadastrada) e o código do aplicativo no celular. Sem o aplicativo cadastrado, a conta entra e só abre a tela Segurança.
- **Recuperação:** 10 códigos de uso único mostrados no cadastro; se tudo se perder, há um comando no servidor.

## D-98 — Até 4 fotos do aparelho recebido na abertura da OS

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "na OS tem que ter a opção de colocar a foto do aparelho recebido (opcional) podendo colocar até 4 fotos"). Completa a D-40.
- **Regra:** o formulário de abertura aceita de 0 a 4 fotos, uma por vez, com miniatura e botão de retirar. Quem pode anexar foto na OS pode anexar aqui.
- **Onde ficam:** em "Fotos do aparelho" da ordem, como fotos de recebimento, com a mesma proteção, limite de 25 MB e prazo das outras. Contam no limite de 12 por ordem; depois da abertura, novas fotos continuam entrando pela tela da ordem.
- **Se uma foto for recusada:** a ordem abre assim mesmo, com as fotos boas, e o aviso diz qual não foi salva.

## D-99 — Link para o cliente acompanhar a ordem de serviço

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "Link do cliente"). A D-05 continua: o cliente não aprova o orçamento pelo link.
- **Regra:** na tela da OS, quem atende cria o link, copia ou envia pelo WhatsApp. O cliente abre sem senha e vê loja, número da OS, aparelho, etapa, datas e o orçamento enviado.
- **Nunca aparece:** nome, telefone, IMEI, defeito, diagnóstico, observações, fotos, custos nem nome de funcionário.
- **Validade:** enquanto a OS anda e por 30 dias depois da entrega ou do cancelamento. Pode ser cancelado antes; um novo link tem outro endereço. Link inválido, vencido ou cancelado responde a mesma página 404.
- **Um link por OS por vez.** O endereço não fica guardado no banco, só o registro de quem criou e de quem cancelou.

## D-100 — Peça usada no conserto sai do estoque

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "Peça da OS baixar do estoque"). Altera o "fora" da D-50; a D-28 continua (quem lança é o administrador).
- **Regra:** ao lançar um custo na OS, o administrador pode escolher uma peça do estoque. A quantidade sai do estoque na hora; anular o custo devolve. Sem peça escolhida, o custo funciona como antes.
- **Valor:** em branco, usa o custo cadastrado na peça vezes a quantidade.
- **Recusas:** aparelho, item arquivado e quantidade maior que o saldo.
- **Histórico:** o item mostra "Usado em conserto", com o link da ordem.

## D-101 — Comprovante de entrada com assinatura na tela

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "Comprovante de entrada com assinatura na tela").
- **Regra:** a OS ganha um comprovante em PDF com aparelho, defeito, condições, acessórios e forma de desbloqueio (nunca a senha). O cliente pode assinar na tela com o dedo, caneta ou mouse, ou no papel impresso.
- **Assinatura:** uma por OS, não muda depois de salva, guardada criptografada no banco. A retenção apaga o nome e a imagem no prazo das fotos; excluir o cliente (D-54) apaga na hora.
- **Limite:** é registro da entrega do aparelho na loja, não assinatura digital com certificado.

## D-102 — Menu recolhido no celular, "Estoque" no menu e logo livre

- **Status / data:** DECIDIDO, 2026-12-22 (dono: "o botão da lua cobre o L da logo no computador, o menu do celular pode ser recolhido e Estoque merece um lugar no menu"). Altera a D-35 só no celular.
- **Regra:** abaixo de 640 px o menu abre e fecha pelo botão "Menu" e volta recolhido a cada tela. Do tablet para cima continua sempre visível.
- **Estoque** é item próprio do menu, depois de Vendas. A logo se ajusta ao espaço e não fica sob o botão de tema.

## D-103 — Abertura da marca também ao abrir o aplicativo instalado

- **Status / data:** DECIDIDO, 2026-12-23 (dono: a abertura "tem que funcionar em todas as versões além do web"). Amplia a D-90.
- **Causa:** a abertura só aparecia depois do login. O aplicativo instalado abre direto no painel enquanto a sessão está ativa, sem login, e por isso não a mostrava.
- **Regra:** no aplicativo instalado (celular ou computador), abrir pelo ícone já logado mostra a mesma abertura, com as mesmas regras (toque ou tecla pula, "reduzir movimento" respeitado). Navegar e atualizar dentro dele não repetem. Depois do login, segue a D-90. No navegador comum nada muda. O usuário Suporte não vê.
- **Limite:** se o celular só traz de volta o aplicativo que ficou aberto em segundo plano, a página não é carregada de novo e a abertura não aparece.
- **Como:** `public/js/abertura-app.js`, carregado no começo do body, usa um molde já presente na página.

## D-104 — Etiqueta com QR Code para o aparelho, opcional

- **Status / data:** DECIDIDO, 2026-12-23 (dono: "pode colocar no sistema e colocar como opcional"). Altera a D-50, que deixava etiquetas de fora, só para a etiqueta da OS.
- **Regra:** começa desligada. O administrador liga em "Dados da loja" e escolhe o tamanho (40 × 25, 50 × 30 ou 60 × 40 mm), confirmando a senha. Ligada, a OS ainda não entregue mostra "Etiqueta do aparelho" para imprimir.
- **Conteúdo:** número da ordem, aparelho e QR. Sem nome, telefone nem defeito, porque a etiqueta fica à vista. O QR leva à tela da OS, que exige login na mesma loja.
- **Leitura:** em Ordens de serviço, "Ler etiqueta" abre a câmera e vai para a ordem. Só aceita endereço do próprio sistema.
- **Quem imprime:** a mesma regra do comprovante de entrada (D-101).

## D-105 — OS com menos campos à vista e menos passos

- **Status / data:** DECIDIDO, 2026-12-23 (dono: "acho que tem muita coisa para ser escrita para iniciar um reparo" e, sobre a lista proposta, "pode fazer 1, 2 e 3"). Altera a D-39 (abertura), a D-61 (marca e modelo, só na abertura da OS), a D-77 e a D-98 (entrega combinada e fotos passam a ficar recolhidas) e a D-72 (fiado no mesmo quadro).
- **Já vem preenchido, e pode ser trocado:** valor do pagamento com o que falta receber; quem retirou e quem aprovou com o nome do cliente; peça disponível na aprovação; técnico, quando a loja só tem um; primeiro item do orçamento com o "Serviço a realizar".
- **Continua sem sugestão:** a forma de pagamento e o canal da aprovação. Sem escolher, nada é gravado.
- **Aparece quando precisa:** marca e modelo (pela pesquisa, ou ao tocar em "Digitar marca e modelo"); fotos e entrega combinada, em "Mais detalhes"; motivo, só na ação que exige motivo. A senha de desbloqueio segue à vista (D-76).
- **Menos passos:** cliente novo com nome e telefone na própria abertura; orçamento já aberto para preencher, gravado só ao salvar ou enviar; pagamento e entrega no mesmo quadro.
- **Receber e entregar:** gravados juntos ou nenhum dos dois. Entregar sem receber é escolha explícita. Receber antes da entrega continua possível.
- **Não muda:** permissões, estados da OS, obrigatoriedade no servidor e regras de dinheiro.

## D-106 — Site comercial, preço único e teste contado da criação do acesso

- **Status / data:** DECIDIDO, 2026-12-23 (prompt do dono "Site comercial do Tecnocel"). Em andamento: nada publicado.
- **Escopo novo:** site de venda do Tecnocel, cadastro de interessados e painel só do dono. O site e os interessados ficam no Master; o Tecnocel não ganha cobrança, robô nem cadastro público.
- **Preço:** um plano só, R$ 89,90 por mês, sem cupom nem desconto. Vale para as lojas vindas do site; o valor por loja (D-84, D-88) continua existindo.
- **Teste:** 7 dias exatos (168 horas) a partir da criação do acesso do cliente. **Altera a D-86**, que contava do registro no Master. Reenviar, editar ou reiniciar não recomeça a contagem.
- **Primeira cobrança:** nunca antes do fim do teste, mesmo que o cliente autorize o pagamento no primeiro dia. Atraso, bloqueio e mensalidade zero seguem como na D-86 e na D-88.
- **Endereço e contato (dono, 2026-12-23):** mmsystem.tech/tecnocelComercial; e-mail, Instagram e LinkedIn do dono à vista no site. O cliente é avisado antes de mudança de preço.
- **Interessados:** deixar os dados no site não cria loja. O dono aprova e converte à mão. Os dados são cifrados no navegador e só abrem no aparelho do dono; o servidor e o Telegram recebem apenas número aleatório, situação e hora.
- **Limite declarado:** depois da conversão, os dados mínimos passam a existir no Master e na loja, como os de qualquer cliente.

## D-107 — Interessados do site: chave só do dono e prazos

- **Status / data:** DECIDIDO, 2026-12-23 (o dono pediu "da melhor forma como outros sites comerciais de lojas assim fazem"). Fica no Master e no site; nada publicado.
- **Prazos:** 2 horas sem mudança viram abandono; 6 meses sem novidade apagam os dados; 7 dias quando a pessoa não deixou contato. Os três são configuráveis no servidor.
- **Salvamento aos poucos:** avisado antes do primeiro campo. A autorização de contato é separada, opcional e vem desmarcada. O visitante apaga tudo pelo próprio formulário.
- **Chave:** criada no aparelho do dono e protegida por uma frase. Só a parte pública vai ao servidor, e só depois de a cópia de segurança ser aberta com sucesso. Uma conta apenas abre a área, com sessão do Master e código do aplicativo.
- **Risco aceito:** sem a frase ou sem uma cópia do arquivo, os interessados se perdem; não existe recuperação pelo servidor. Quem controlar o servidor pode trocar o código da página; a cifra protege o banco e as cópias, não substitui a segurança do servidor.

## D-108 — Interessado vira cliente: aviso no Telegram, loja criada à mão e primeira cobrança depois do teste

- **Status / data:** DECIDIDO, 2026-12-23 (prompt do dono "Site comercial do Tecnocel", itens 10 a 13). Fica no Master; nada publicado.
- **Aviso:** usa o robô que o Master já tem. A mensagem leva só tipo, referência, situação e hora; nome, telefone, e-mail e loja nunca vão. Se o Telegram cair, o aviso espera numa fila e o cadastro não é afetado.
- **Robô:** responde só ao dono, em conversa privada. Entrega um link de 10 minutos e uso único, que ainda exige login do Master, código do aplicativo e a frase da chave.
- **Loja:** só depois de marcar "Contratou" e confirmar. Repetir não cria loja em dobro. Nada é enviado sozinho ao cliente: o dono copia o link e manda.
- **Cobrança:** o cliente precisa autorizar o cartão; o Master não agenda cobrança sozinho. Autorizou durante o teste: a primeira cobrança fica para o fim das 168 horas. Autorizou depois: cobra na hora.
- **Atraso:** cobrança recusada e depois aprovada numa nova tentativa tira a loja do atraso. Antes o pagamento era registrado e o atraso continuava. Corrigido só para o Tecnocel; o Comandiva não mudou.

## D-109 — Link para o administrador criar a senha

- **Status / data:** DECIDIDO, 2026-12-23 (mesmo prompt: "Não envie senha inicial em texto aberto pelo Telegram"). Vale para a loja que nasce de um interessado; o cadastro direto no Master segue com senha temporária.
- **Regra:** vale 72 horas e uma vez. Gerar outro invalida o anterior. Depois de usado, um reenvio não troca a senha do cliente. O banco guarda só o resumo (hash) do código.
- **Endereço:** `/ativar#token=...`. O código vai depois do "#", que não chega ao servidor nem aos registros, e sai da barra ao abrir.
- **Depois da senha:** o login e as duas etapas do administrador continuam obrigatórios.
- **Pagamento (correção):** o botão "Pagar no Mercado Pago" abre uma página curta que leva ao pagamento. O redirecionamento direto era barrado pelo navegador (CSP `form-action`), sem aviso. As datas da mensalidade passam a usar o horário de Fortaleza.

## D-110 — Quem cancela com o mês pago usa até o fim do mês pago

- **Status / data:** DECIDIDO pelo dono, 2026-12-25 ("Pode corrigir"). Ajusta a D-86, que bloqueava na hora toda assinatura cancelada.
- **Regra:** se a loja em dia cancela direto no Mercado Pago, segue aberta até o fim do período já pago e só então é bloqueada, igual ao cancelamento registrado pelo Master. Vale só para o Tecnocel; o Comandiva não muda.
- **Sem mês grátis:** só conta pagamento aprovado e não devolvido. Se o período virou sem pagamento novo, vale um mês (30 dias) depois do último pagamento. Sem pagamento que cubra o dia, ou em atraso, a mensalidade encerra na hora, como antes.
- **Voltar a assinar antes do fim:** não bloqueia enquanto o cartão não é autorizado, e a nova cobrança só acontece no fim do período já pago.
- **Tela:** "Sua mensalidade" diz até quando a loja funciona. Depois do fim, a tela e a faixa do topo dizem que a mensalidade foi cancelada, e não "falta de pagamento".

## D-111 — Pedido do site chega no robô próprio do Tecnocel

- **Status / data:** DECIDIDO pelo dono, 2026-12-25: sem tela de interessados, com os dados chegando em um robô do Telegram só do Tecnocel, separado do Comandiva. Fica no Master e no site; publicado no mesmo dia.
- **Troca:** substitui a chave e a frase da D-107 e, na D-108, o aviso sem dados pessoais, a tela, o link de 10 minutos e a conversão pelo cadastro. Os prazos, o salvamento aos poucos e a regra da primeira cobrança continuam.
- **Mensagem:** nome, loja, WhatsApp e e-mail, com botão para chamar no WhatsApp. Quem parou no meio só gera mensagem se aceitou o contato. Se o Telegram cair, o pedido espera na fila, sem limite de tentativas.
- **Separação:** pedidos do site e avisos de mensalidade das lojas do Tecnocel vão para o robô novo; Comandiva e alertas gerais do Master ficam no antigo.
- **Loja nova:** criada à mão em "Nova loja" no Master, que agora entrega o link da D-109 em vez de senha temporária.
- **Guarda:** no servidor os dados ficam cifrados com chave do próprio servidor e saem um dia depois da entrega. A mensagem é apagada em 6 meses ou quando a pessoa apaga pelo formulário; passadas 48 horas o Telegram não deixa apagar, e o texto é trocado por um aviso sem dados.
- **Risco aceito:** os dados ficam legíveis na conversa do Telegram, empresa de fora do Brasil. Quem controlar o servidor também consegue abri-los até a cópia sair. A política de privacidade do site diz isso.

## D-112 — Atlas visual da arquitetura

Pedido do dono em 2026-12-26: ter o desenho da arquitetura guardado no projeto, usado em todo o desenvolvimento e sempre de acordo com o que entra no GitHub.

- **Onde:** `docs/arquitetura/atlas-tecnocel.html`, um arquivo só, que abre sem internet.
- **Atualização:** o gancho `.githooks/pre-commit` refaz o atlas com o código do próprio commit. O GitHub só confere (`.github/workflows/arquitetura.yml`), sem permissão para gravar: assim não surgem commits automáticos no histórico.
- **Conteúdo:** só nomes de arquivos, quantidade de linhas e ligações entre classes. Nenhum dado de loja ou de cliente.

## D-114 — Cupom da ordem de serviço em 58 mm
- **Decisão do dono (2026-12-29):** a loja imprime um cupom para o cliente ao abrir a OS, só depois de a ordem estar gravada.
- **Conteúdo:** nome da loja em destaque, número da OS, cliente, aparelho, valor inicial (ou "a definir"), entrega combinada, etapas e o QR do acompanhamento (D-99). Nunca traz senha, IMEI nem observação interna.
- **Regra:** a primeira via sai uma vez por ordem; as outras são pedidas na tela da OS e saem marcadas. Impressora desligada não impede de abrir a OS. Vale também para o retorno em garantia.
- **Vendas:** a venda no balcão imprime um comprovante com o aviso de que não é documento fiscal. Cada impressora escolhe se imprime ordens e vendas.
- **Ligação:** a impressora fica ligada a um computador com Chrome ou Edge; o iPhone abre a ordem e o papel sai no balcão. O modelo real ainda não foi testado.
- **Não muda:** etiqueta (D-104), comprovante de entrada em A4 (D-101) e termo de garantia (D-93).

## D-115 — Pesquisa do estoque na venda
- **Pedido do dono (2026-12-29):** na venda, em peças, acessórios e aparelhos, escrever e ver sugestões do estoque.
- **Regra:** um campo de pesquisa substitui a lista fechada de até 300 itens. Procura no nome, no código e no IMEI, em qualquer ordem e sem acento; mostra até oito itens com saldo do tipo escolhido.

## D-116 — Produto já cadastrado: perguntar e repor
- **Pedido do dono (2026-12-29):** o produto cadastrado uma vez fica salvo; ao cadastrar o mesmo de novo, o sistema mostra e pergunta se é o mesmo, porque o estoque pode estar zerado e receber reposição.
- **Regra:** no cadastro, o nome ou o código de barras digitado traz até cinco itens do mesmo tipo, com o saldo, inclusive zerados e arquivados. Tocar no item abre a entrada de estoque dele; o arquivado volta com a entrada. Nome igual faz a tela perguntar antes de gravar; a pessoa ainda pode dizer que é outro produto.
- **Aparelho:** só o IMEI identifica, porque cada aparelho é único.
- **Financeiro:** a venda guarda o custo do dia; repor com custo novo não muda o lucro das vendas antigas. A entrada não lança despesa sozinha.

## D-117 — Venda rápida com foto e abas
- **Pedido do dono (2026-12-29):** ele trabalha só e precisa vender rápido: ver a lista com a foto ao lado do nome e grupos como carregador e fone, sem refazer o estoque.
- **Regra:** Vendas abre com a lista dos itens com saldo. Um toque no + põe um no carrinho e no − tira um, sem passar do saldo. As abas saem da primeira palavra do nome, quando dois itens ou mais a repetem; "Mais vendidos" conta as vendas não anuladas de 90 dias. O campo do código também pesquisa pelo nome.
- **Itens já cadastrados:** entram na lista e nas abas como estão. O nome de peça e acessório passa a poder ser corrigido na tela do item.
- **Continua igual:** venda fora do estoque ou com outro preço, cliente obrigatório para aparelho com termo, pagamento e fechamento.

## D-118 — Apagar produto do estoque
- **Pedido do dono (2026-12-29):** ter a opção de apagar um produto.
- **Regra:** só o administrador, com a senha recente e confirmação. O que restava sai por ajuste, o código de barras fica livre e o item some do estoque, da venda e das sugestões. As vendas, as ordens e o histórico continuam. O suporte nunca apaga.
- **Aparelho:** se o mesmo IMEI voltar à loja, a entrada traz o item de volta.
- **Venda anulada depois (dono, 2026-12-29):** a unidade volta e o produto reaparece no estoque e na venda, com o mesmo nome, preço e foto. Vale também para a peça de um custo de OS anulado. O código de barras não volta, porque pode já estar em outro produto: a loja lê o código de novo na tela do item.

## D-119 — Resumo do mês clicável
- **Pedido do dono (2026-12-30):** tocar num quadro do "Resumo do mês" do painel e ver o que forma o número.
- **Regra:** os oito quadros abrem uma lista (`/resumo/{quadro}?mes=AAAA-MM`) com as mesmas contas do resumo, então a soma da lista é o número do quadro. Estorno e anulação aparecem com valor negativo, na data em que foram feitos. Cada linha leva à ordem, à venda ou ao fiado do cliente.
- **Quem vê:** só quem já vê o resumo (`report.view`).
- **A receber:** lista só as ordens entregues, como o quadro. O fiado das vendas continua na tela Fiado.

## D-120 — Desconto na venda e preço travado
- **Pedido do dono (2026-12-30):** a venda abaixo do preço precisa aparecer: valor, desconto e total. Opção escolhida: todo vendedor pode dar desconto, sem limite de porcentagem, com o nome registrado.
- **Preço:** produto do estoque com preço cadastrado sai por esse preço; o servidor recusa outro. Item sem preço ou fora do estoque continua com o preço digitado. Se o preço mudar com o carrinho aberto, a tela mostra o novo e pede para finalizar de novo.
- **Desconto:** vale para a venda inteira, em reais ou porcentagem, e é repartido entre os itens com soma exata. Precisa sobrar pelo menos um centavo por item; brinde não entra aqui.
- **Contas:** vendas, lucro, fiado e taxa do cartão usam o valor com desconto. Relatórios mostram o total de descontos do período e por vendedor; a venda anulada devolve o desconto na data da anulação.
- **Vendas antigas:** ficam iguais, com desconto zero.
