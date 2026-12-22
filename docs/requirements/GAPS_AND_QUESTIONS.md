# Lacunas, ambiguidades e contradições do prompt

Análise da Fase 0 sobre o [PROMPT_MESTRE.md](PROMPT_MESTRE.md). Data da análise: 2026-11-13. Legenda de evidência: CONFIRMADO (visto no texto do prompt ou nos documentos locais citados), PROVÁVEL, DESCONHECIDO. Nada de fonte externa foi verificado nesta tarefa; itens que dependem de lei ou da Meta estão marcados.

Regra de escopo (§3): cada recomendação abaixo é a opção mais simples; nada aqui cria funcionalidade nova sem decisão.

## Índice

| ID | Tema | Decisão do dono |
|---|---|---|
| G-01 | DECIDIDO: sistema único multiempresa | Não (decidido). Subpontos G-01a a G-01c sim. |
| G-02 | Status do item 12 x fluxo do item 2.1 | Sim |
| G-03 | Quem aprova o orçamento e como | Sim |
| G-04 | "Não armazenar senha do aparelho" x necessidade do técnico | Sim |
| G-05 | DECIDIDO: acumulação de funções x MFA (D-26, D-27) | Não (decidido) |
| G-06 | DECIMAL no banco x aritmética em PHP | Não (técnica; informar o dono) |
| G-07 | O que conta como faturamento | Sim |
| G-08 | RLS para uma loja x várias | Sim (aprovar o custo de complexidade) |
| G-09 | DECIDIDO: catálogo de indicadores aprovado (D-29) | Não (decidido) |
| G-10 | "Sistema comercial" x prompt de uma loja | Sim (confirmar fora de escopo) |
| G-11 | Nome do sistema centralizado em configuração | Não |
| G-12 | Definição de MVP e prioridades | Sim |
| G-13 | Garantia legal (CDC) x campos do prompt | Sim (jurídico) |
| G-14 | Meta/WhatsApp: regras e custos | Sim (após pesquisa) |
| G-15 | LGPD: prazo de comunicação de incidente | Sim (jurídico) |
| G-16 | Retenção e fotos | Sim |
| G-17 | Papel do técnico e visibilidade | Sim |
| G-18 | Outras inconsistências menores | Parcial |
| G-24 | DECIDIDO: técnico não registra peça usada na v1 (D-28) | Não (decidido) |
| G-25 | Retorno em garantia: garantia sobre garantia e abertura fora do prazo | Não (D-41) |
| G-26 | Pós-venda para OS entregue sem conserto | Não (D-45) |

## Situação atual (atualizada em 2026-11-13 após D-13 a D-22 e T-01 a T-12)

Resolvido: G-01 (com subpontos), G-02, G-03, G-04, G-06, G-07, G-08, G-11, G-17 e G-18(a). Também resolvidas as lacunas financeiras G-19 a G-22 (ver FINANCIAL_RULES.md): G-19 por D-17 e D-22, G-20, G-21 e G-22 por D-21.

Seguem abertos: validação jurídica (G-13, G-15), retenção (G-16), preços e regras da Meta (G-14, G-01c), hospedagem (G-18d, D-11), catálogo de relatórios (G-09), confirmação de escopo comercial (G-10), escopo do MVP (G-12) e RPO (G-18c). As decisões estão em [../DECISIONS.md](../DECISIONS.md) e [../decisions/TECHNICAL.md](../decisions/TECHNICAL.md). Resolvidos em 2026-11-14: G-05 (D-26 e D-27) e G-23(a) (D-25).

### Lacunas financeiras G-19 a G-22

| ID | Pergunta | Situação |
|---|---|---|
| G-19 | Quando nasce o valor cobrado | DECIDIDO: na entrega (D-17); pagamento só após orçamento aprovado (D-22) |
| G-20 | Métodos de pagamento | DECIDIDO (D-21): dinheiro, Pix, cartão de débito e cartão de crédito |
| G-21 | Desfazer recusa | DECIDIDO (D-21): nova OS |
| G-22 | Diagnóstico cobrado na recusa | DECIDIDO (D-21): sem taxa de diagnóstico na v1 |
## Itens

### G-01 — DECIDIDO: sistema único multiempresa

- **Situação:** DECIDIDO (D-01, D-07, D-13, T-02). Subpontos: G-01a e G-01b DECIDIDOS (D-07, D-13); G-01c ABERTO (WhatsApp por loja, ver WHATSAPP_INTEGRATION.md); G-01d fora do escopo; G-01e DECIDIDO provisoriamente: fixos America/Fortaleza e BRL na v1 (T-11).

- **Onde no prompt:** Prompt: §1/§2 ("uma loja", "único ponto físico"), §2.2 ("novas unidades"), §19 (company_settings), §17, §23, §29. O prompt foi escrito para uma loja e chama o produto de sistema de gestão de uma empresa.
- **Problema/opções:** O dono decidiu: Tecnocel é um sistema único hospedado que atende várias lojas, com dados isolados por loja. Isso contradiz §2 (uma loja) e antecipa o que §2.2 deixava para o futuro ("novas unidades"); a regra de escopo §3 não impede, pois agora é requisito aprovado.
- **Recomendação:** DECIDIDO. Registrar em docs/DECISIONS.md e ajustar o prompt na próxima versão. Impactos detalhados na seção "Impacto da decisão multiempresa" abaixo. Itens abertos derivados: G-01a (modelo de usuário em várias lojas), G-01b (operador da plataforma), G-01c (WhatsApp por loja), G-01d (cobrança/planos: fora do escopo, não criar sem pedido).
- **Precisa de decisão do dono:** Não (decidido). Subpontos G-01a a G-01c sim.

### G-02 — Status do item 12 x fluxo do item 2.1

- **Situação:** DECIDIDO (D-02, D-14, D-15, D-16, D-21, T-08). (a) finalização é evento; (b) recusa vai a Pronto para retirada com outcome not_repaired; (c) retorno em garantia = nova OS vinculada (D-03); (d) status fixos; (e) sem validade de orçamento na v1.

- **Onde no prompt:** §2.1 lista Recebimento, Cadastro, Diagnóstico, Orçamento, Aprovação, Conserto, Finalização, Entrega, Garantia, Pós-venda. §12 lista 8 status: Recebido, Em diagnóstico, Aguardando aprovação, Aguardando peça, Em conserto, Pronto para retirada, Entregue, Cancelado.
- **Problema/opções:** (a) Falta etapa de "Finalização"/teste: nenhum status separa fim do conserto de pronto para retirada; "Pronto para retirada" pode cumprir esse papel. (b) Após recusa do orçamento não há destino definido: Cancelado? Pronto para retirada sem reparo? (c) "Garantia" e "Pós-venda" não são status, mas retorno em garantia (§15, §16, §40.12) não tem fluxo: reabrir a OS entregue ou criar nova OS vinculada? (d) Status é um conjunto fixo ou configurável? (e) Orçamento expirado sem resposta.
- **Recomendação:** (a) Manter 8 status e tratar "finalização" como evento (data de conclusão, §11 Execução) na transição Em conserto → Pronto para retirada; evita escopo novo. (b) Recusa leva a "Pronto para retirada" com marca sem reparo (cobrança só de diagnóstico, se a loja cobrar) ou a Cancelado com justificativa obrigatória; escolher uma. (c) Retorno em garantia = nova OS vinculada à original (OS entregue é imutável, §12 proíbe apagar; §40.12 pede vínculo). (d) Fixo no MVP. Reparo360 usa estado EM_TESTE, PRONTA_RETIRADA_SEM_REPARO, ENCERRADA e nova OS com origem (RN-007).
- **Precisa de decisão do dono:** Sim

### G-03 — Quem aprova o orçamento e como

- **Situação:** DECIDIDO (D-05).

- **Onde no prompt:** §9 (perfis), §13 ("Aprovação", "Registrar recusas"), §40.7. Não diz quem registra, nem se o cliente aprova sozinho.
- **Problema/opções:** Aprovação é presencial (atendente registra), por telefone/WhatsApp (remota) ou por link? Quem comunica é o cliente titular ou terceiro autorizado? Que prova guardar (nome, canal, data, versão aprovada)? Técnico pode aprovar? Aprovação por WhatsApp exigiria resposta inbound e conflita com consentimento/templates (§17).
- **Recomendação:** MVP: aprovação registrada por funcionário (atendente/admin) com canal (presencial, telefone, WhatsApp), nome de quem aprovou, data/hora e versão exata do orçamento; técnico não aprova. Aprovação remota autônoma pelo cliente fica fora do escopo até pedido. Reparo360 (RN-040/041/042) exige verificação do consumidor para remota e rotula a presencial; reaproveitar o rótulo e não simular código.
- **Precisa de decisão do dono:** Sim

### G-04 — "Não armazenar senha do aparelho" x necessidade do técnico

- **Situação:** DECIDIDO (D-06).

- **Onde no prompt:** §10 e §11 proíbem guardar senhas ou padrões; técnico precisa testar o aparelho desbloqueado.
- **Problema/opções:** Sem senha o técnico não testa funções internas. Opções: (1) cliente desbloqueia na presença do técnico; (2) campo temporário apagado na entrega/cancelamento; (3) só um indicador "senha informada / cliente presente". A opção 2 viola a letra do prompt.
- **Recomendação:** Opção 3 + opção 1: registrar apenas que o cliente informou ou desbloqueou, sem valor. Se o dono quiser campo temporário, alterar o prompt explicitamente e definir criptografia, apagamento automático e auditoria. Reparo360: RN-011 (não armazena em cadastro comum, campo temporário em pendência P-08) e checklist com "senha informada".
- **Precisa de decisão do dono:** Sim

### G-05 — Acumulação de funções x MFA

- **Situação:** DECIDIDO pelo dono em 2026-11-14. Método (T-06): TOTP por permissão efetiva; redefinição por outro administrador da loja, auditada. Dono único sem MFA: o operador redefine por comando artisan, auditado (D-26). Segregação: a mesma pessoa pode aprovar, entregar e receber, com autor registrado (D-27).

- **Onde no prompt:** §9: perfis cumuláveis; MFA obrigatório para "administradores".
- **Problema/opções:** Quem acumula Atendente+Administrador é administrador? A permissão decide ou o rótulo? Dono sem celular compatível? Como recuperar MFA perdido sem criar backdoor? Qual segundo fator (TOTP, WhatsApp)?
- **Recomendação:** MFA obrigatório para quem tem qualquer permissão administrativa (por permissão efetiva, não por nome do perfil); TOTP; códigos de recuperação de uso único; recuperação por outro admin da loja ou pelo operador da plataforma com auditoria. Decisão do método com o dono. Conflito de segregação: quem aprova e entrega e registra pagamento pode ser a mesma pessoa; avaliar impacto na auditoria.
- **Precisa de decisão do dono:** Não (decidido, D-26 e D-27)

### G-06 — DECIMAL no banco x aritmética em PHP

- **Situação:** DECIDIDO (D-20, T-01).

- **Onde no prompt:** §14.2: DECIMAL/NUMERIC no banco, nunca float. Não diz como calcular no PHP.
- **Problema/opções:** PDO/Eloquent devolvem DECIMAL como string, mas casts "decimal" e somas em PHP podem virar float. Arredondamento, rateio de desconto e comparação não estão especificados.
- **Recomendação:** Calcular em PHP com inteiros em centavos ou com BCMath/biblioteca decimal (um value object Money), nunca float; casts explícitos; arredondamento definido (ex.: meio para cima, 2 casas) e testado; coluna NUMERIC(12,2) ou superior. Reparo360 usa centavos inteiros (RN-030) e total sempre calculado no servidor (RN-031). Teste automatizado que falha se float aparecer em dinheiro (rg/regra de lint). Decisão técnica registrada em DECISIONS.md.
- **Precisa de decisão do dono:** Não (técnica; informar o dono)

### G-07 — O que conta como faturamento

- **Situação:** DECIDIDO (D-04, D-17, D-22). Faturamento = recebido; A receber nasce na entrega. Ver FINANCIAL_RULES.md.

- **Onde no prompt:** §14.2 "valores cobrados segundo a regra documentada"; "Diferenciar regime de realização e recebimento"; §16 "data real do evento"; §13 recusas não contam.
- **Problema/opções:** A regra documentada não existe. Faturamento nasce na aprovação, na conclusão ou na entrega? Entra o valor cobrado integral mesmo pendente (competência)? Estorno e desconto pós-entrega reduzem o mês original ou o corrente? Pagamento antecipado/sinal antes da entrega? Garantia (retrabalho sem cobrança)?
- **Recomendação:** Definir: Faturamento (realização) = valor cobrado da OS na data de entrega; Recebimento (caixa) = soma de pagamentos pela data do pagamento; A receber = faturado - recebido - ajustes. Relatórios mostram as duas visões rotuladas, nunca misturadas. Estorno aparece na data do estorno, sem reescrever o mês passado. Reparo360 só tem RN-070 (orçado nunca vira faturamento); recebimento é V2 lá, sem regra reaproveitável.
- **Precisa de decisão do dono:** Sim

### G-08 — RLS para uma loja x várias

- **Situação:** DECIDIDO (D-08, T-02).

- **Onde no prompt:** §23: "Avaliar RLS conforme necessidade"; RLS não substitui Policies.
- **Problema/opções:** Com uma loja, RLS pouco acrescentaria. Com multiempresa (G-01), é defesa em profundidade contra vazamento entre lojas, mas exige contexto por conexão/transação, cuidado com pooling, jobs e migrações (dono da tabela, BYPASSRLS, FORCE).
- **Recomendação:** Com G-01 decidido, RLS por store_id passa de "avaliar" para recomendado: papel da aplicação sem BYPASSRLS e sem ser dono das tabelas, FORCE ROW LEVEL SECURITY, contexto definido por SET LOCAL a cada transação/job, política fail-closed (sem contexto = sem linhas). Policies do Laravel seguem como controle principal. Papel de migração e papel de backup separados. Testes dedicados (QA-M02).
- **Precisa de decisão do dono:** Sim (aprovar o custo de complexidade)

### G-09 — Relatórios por data de evento

- **Situação:** DECIDIDO em 2026-11-19 (D-29): catálogo aprovado com R-1 a R-6. Fonte de datas definida em T-11 (UTC no banco, agrupamento no fuso da loja). Proposta escrita em 2026-11-19: [../REPORTS_CATALOG.md](../REPORTS_CATALOG.md), com 14 indicadores e as decisões R-1 a R-6 para o dono.

- **Onde no prompt:** §16: relatórios usam data real do evento; mensais/anuais/por período.
- **Problema/opções:** Faltam definições: "concluída" = data de conclusão do serviço ou status pronto? "Entregue" = data/hora da entrega. Fuso: um evento às 23h30 de Fortaleza cai no dia seguinte em UTC. Cancelada após entrega? Reabertura muda o mês? Cada indicador sem fonte/fórmula definida.
- **Recomendação:** Catálogo de indicadores com fonte, data de evento, fórmula, inclusões e exclusões (modelo da tabela de indicadores do Reparo360, RN-070/071: cada OS conta uma vez por indicador). Eventos em UTC no banco, agrupamento por mês no fuso da loja (America/Fortaleza, §19). Eventos imutáveis (service_order_events) como fonte.
- **Precisa de decisão do dono:** Sim (aprovar o catálogo)

### G-10 — "Sistema comercial" x prompt de uma loja

- **Situação:** PARCIAL: cobrança, planos e painel comercial seguem fora do escopo (D-13 mantém só comandos de plataforma). ABERTO: confirmação explícita do dono.

- **Onde no prompt:** Prompt §1, §2 e §19 (uma empresa); instrução do dono: sistema "comercial".
- **Problema/opções:** Resolvido em parte por G-01. Restam: cobrança e planos, onboarding de lojas, suporte, contrato, limites por loja. O prompt não pede nada disso e §3 proíbe criar além do solicitado.
- **Recomendação:** Não criar cobrança, planos nem painel de vendas. Prever só o mínimo para operar várias lojas (cadastro de loja, primeiro administrador, suspensão). Qualquer outra necessidade comercial entra como novo requisito aprovado.
- **Precisa de decisão do dono:** Sim (confirmar fora de escopo)

### G-11 — Nome do sistema centralizado em configuração

- **Situação:** DECIDIDO (D-12).

- **Onde no prompt:** Instrução do dono; prompt cita o nome em título, docs e textos.
- **Problema/opções:** Nome/marca espalhados em views, e-mails, templates WhatsApp e docs geram inconsistência e dificultam white label por loja.
- **Recomendação:** Constante/config central (config/app.name e uma configuração de marca); textos usam essa fonte; dados da loja (nome fantasia, contato, logotipo) vêm de configurações da loja. Teste que falha se o nome antigo aparecer no repositório (rg).
- **Precisa de decisão do dono:** Não

### G-12 — Definição de MVP e prioridades

- **Situação:** ABERTO: confirmar entrega parcial (F1 a F3) antes do MVP completo. Ordem das fases proposta no parecer de arquitetura.

- **Onde no prompt:** §14.1 e 40 citam MVP/primeira versão sem listar; §39 define 6 fases.
- **Problema/opções:** Qual fase fecha o MVP? WhatsApp (F4) e relatórios (F5) estão nos critérios de aceitação da primeira versão (§40.13 a 40.17).
- **Recomendação:** Tratar a primeira versão como F1 a F5 mais o hardening de F6, conforme §40. Confirmar com o dono se pode haver entrega parcial (F1 a F3) para uso real antes.
- **Precisa de decisão do dono:** Sim

### G-13 — Garantia legal (CDC) x campos do prompt

- **Situação:** RESOLVIDO em 2026-11-20 pela D-43: 90 dias (CDC art. 26, II, conferido no Planalto) a partir da retirada, por decisão do dono. Confirmado pela D-71 (2026-11-29): começa na entrega, quando o cliente assina e recebe o termo.

- **Onde no prompt:** §15: arts. 24, 25, 26 e 50; início da garantia diferente de conclusão, disponibilização e retirada.
- **Problema/opções:** Art. 26 do CDC (CONFIRMADO em memória, não reconsultado nesta sessão: fonte Lei 8.078/1990, planalto.gov.br, a verificar): 90 dias para serviço e produto duráveis, contados do término da execução do serviço (§1º). O prompt exige distinguir datas; a data inicial a adotar não está definida. Peças trocadas e serviço podem ter prazos distintos.
- **Recomendação:** Encaminhar à validação jurídica (§15, §40.11). Armazenar as datas separadas (conclusão, disponível para retirada, retirada) e deixar o início da garantia como regra configurada por advogado, com piso legal travado. Marcar PROVÁVEL até conferir o texto vigente.
- **Precisa de decisão do dono:** Sim (jurídico)

### G-14 — Meta/WhatsApp: regras e custos

- **Situação:** ABERTO: preços e regras oficiais da Meta (D-09 mantém o recurso desligado até confirmar).

- **Onde no prompt:** §17 e §17.1: janelas, templates, categorias, mensagem iniciada pela empresa; sete dias após entrega.
- **Problema/opções:** Mensagem de pós-venda iniciada pela empresa exige template aprovado e opt-in; categoria (utility vs marketing) altera custo. As regras da Meta mudam. Não foram verificadas nesta tarefa.
- **Recomendação:** DESCONHECIDO até consultar developers.facebook.com/docs/whatsapp (E-outros). Não assumir preço nem categoria. Com multiempresa: ver G-01c.
- **Precisa de decisão do dono:** Sim (após pesquisa)

### G-15 — LGPD: prazo de comunicação de incidente

- **Situação:** confirmado pelo dono na D-71 (2026-11-29). RESOLVIDO em 2026-11-20 pela D-44: loja controladora, Tecnocel operador; loja comunica ANPD e titulares em 3 dias úteis (Res. 15/2024); Tecnocel avisa a loja em até 24 horas.

- **Onde no prompt:** §29.1 manda consultar a Res. CD/ANPD 15/2024 e não fixar prazo sem verificar.
- **Problema/opções:** Pesquisa feita nesta sessão não retornou texto verificável; nenhum prazo foi aferido.
- **Recomendação:** DESCONHECIDO. Não registrar prazo. Consultar gov.br/anpd e a resolução antes de redigir INCIDENT_RESPONSE.md. Com multiempresa, quem comunica é a loja (controladora); o Tecnocel (operador) deve avisá-la, prazo contratual a definir.
- **Precisa de decisão do dono:** Sim (jurídico)

### G-16 — Retenção e fotos

- **Situação:** ajustado pela D-71 (2026-11-29): fotos e senha de desbloqueio criptografadas até o fim da garantia; dados do cliente 5 anos. RESOLVIDO em 2026-11-20 pela D-44 (tabela de guarda por dado, com base na LGPD, no CDC art. 27 e no Marco Civil art. 15). A eliminação automática é o próximo lote.

- **Onde no prompt:** §22 "retenção definida", §29 política de retenção por categoria, sem prazos.
- **Problema/opções:** Nenhum prazo informado. Prazos legais fiscais/consumeristas dependem de enquadramento.
- **Recomendação:** Não inventar prazos; levantar com assessoria jurídica/contábil. Registrar como pendência para SECURITY_BASELINE e política LGPD.
- **Precisa de decisão do dono:** Sim

### G-17 — Papel do técnico e visibilidade

- **Situação:** DECIDIDO NA PROPOSTA (T-07: técnico vê só OS atribuídas e não vê valores). Confirmar em PERMISSIONS_MATRIX.md.

- **Onde no prompt:** §9: técnico vê OS "atribuídas ou autorizadas". Quem autoriza? Vê dados financeiros e telefone do cliente?
- **Problema/opções:** Princípio da necessidade (§29) sugere ocultar valores e dados pessoais não necessários.
- **Recomendação:** Matriz: técnico vê aparelho, defeito, notas técnicas, peças; não vê pagamentos nem valores. Atendente vê financeiro da OS mas não relatórios. Definir em PERMISSIONS_MATRIX.md. Reparo360: técnico limitado ao rascunho do orçamento (P-13).
- **Precisa de decisão do dono:** Sim

### G-18 — Outras inconsistências menores

- **Situação:** PARCIAL: (a) DECIDIDO (D-19, T-07); (b) tabelas do §19 são sugestão; (c) ABERTO: RPO de 1 h e custo; (d) ABERTO: hospedagem fica para o final (D-11).

- **Onde no prompt:** §9 "Administrador/Proprietário" (um só perfil) x §19 roles/permissions; §19 tabelas "a avaliar" x §3; §30 PITR e RPO 1 h x custo de §25; §24 plano Hostinger não escolhido.
- **Problema/opções:** (a) Papéis fixos ou editáveis? (b) lista de tabelas é sugestão, não obrigação. (c) RPO 1 h exige WAL archiving contínuo; backup diário não cumpre. (d) Hostinger e preços DESCONHECIDOS aqui.
- **Recomendação:** (a) 3 perfis semeados e permissões fixas no MVP; (c) já previsto na própria §30: documentar risco residual se o orçamento não permitir.
- **Precisa de decisão do dono:** Parcial

### G-23 — Notas de versão e geração da versão (D-24)

- **Situação:** (a) DECIDIDO pela D-25 em 2026-11-14: só o botão "Atualizar agora", sem notas de versão. (b) ABERTO, de implantação (G-23b): o aviso foi implementado no lote 1.6a, mas a geração de APP_VERSION na implantação ainda não existe e o valor hoje é 'dev'. Origem: D-24 (aviso de nova versão).
- **Problema/opções:** (a) notas de versão: mostrar ou não uma linha opcional "o que mudou" no aviso (sim/não, a decidir pelo dono; padrão da v1: não); (b) docs/DEPLOYMENT.md ainda não existe: a implantação deve gerar e publicar a versão (APP_VERSION/tag de release) a cada release, e o documento deve registrar esse passo quando for criado (hospedagem só no final, D-11).
- **Recomendação:** (a) começar sem notas; (b) incluir a geração da versão no roteiro de implantação.
- **Precisa de decisão do dono:** Não (item a decidido pela D-25; item b é de implantação)

### G-24 — Peça usada registrada pelo técnico (lote 3.1)

- **Situação:** DECIDIDO pelo dono em 2026-11-18 (D-28): opção (c), sem registro do técnico na v1. Antes: o lote 3.1 entregou só o livro de custos do administrador (`cost.record`, `cost.void`); `parts.record_usage` do técnico ficou sem tela.
- **Onde:** PERMISSIONS_MATRIX.md: o técnico tem `parts.record_usage` ("informa peça, quantidade e descrição") e não vê nem digita valores (G-17, com "Confirmar com o dono"). docs/database/04-orcamentos-financeiro.md: a peça usada é linha `kind='part'` de `service_order_costs`, com `amount` obrigatório.
- **Problema/opções:** (a) `amount` opcional só em linha de peça lançada pelo técnico; o administrador anula e relança com o custo (o custo da OS fica incompleto até lá). (b) registro próprio de peça usada, sem dinheiro, numa tabela nova; o administrador lança o custo à parte. (c) sem registro do técnico na v1: o administrador lança peças e custos.
- **Recomendação:** (c) para a v1, por ser o mais simples e não criar tabela nem exceção à coluna obrigatória; (b) se o técnico precisar registrar a peça no momento do conserto.
- **Precisa de decisão do dono:** Não (decidido, D-28)

### G-25 — Retorno em garantia: garantia sobre garantia e abertura fora do prazo (lote 3.5)

- **Situação:** RESOLVIDO (a) em 2026-11-20 pela D-41: o dono decidiu que o aparelho que volta na garantia sai com garantia nova. (b) segue como está (abertura permitida, prazo apurado gravado e decisão humana), sem objeção do dono.
- **(a) Garantia sobre garantia:** o conserto gratuito de um retorno coberto gera nova garantia? docs/database/05 marca como decisão do dono. Hoje: não gera. O retorno não coberto (pago) gera garantia como qualquer conserto.
- **(b) Abrir retorno fora do prazo:** a PERMISSIONS_MATRIX pede "dentro do prazo calculado", mas docs/database/05 permite cobrir fora do prazo como cortesia, com motivo. Hoje: a abertura é permitida, o prazo apurado (dentro, fora ou pendente) fica gravado e a decisão é humana (D-03). Enquanto o parecer jurídico não sair (G-13), o prazo é sempre "pendente de definição".
- **Recomendação:** (a) não gerar nova garantia no retorno coberto, para não estender a garantia indefinidamente; (b) manter a abertura permitida e a cortesia registrada.
- **Precisa de decisão do dono:** Não (D-41)

### G-26 — Pós-venda para OS entregue sem conserto (lote 4.1)

- **Situação:** RESOLVIDO em 2026-11-20 pela D-45: o dono escolheu a opção (a), manter como está. docs/database/02 marcava como PROVÁVEL que só OS consertada recebe a mensagem de pós-venda.
- **Hoje:** a tarefa de 7 dias só nasce para OS entregue com desfecho "consertado". Recusa e devolução sem conserto não recebem.
- **Recomendação:** manter assim (a mensagem de pós-venda pergunta sobre o conserto feito).
- **Precisa de decisão do dono:** Não (D-45)

### G-27 — Intervalo máximo do relatório por período (lote 6.1)

- **Situação:** RESOLVIDO, 2026-11-19: o dono escolheu a opção (a), registrada em D-30. O THREAT_MODEL (TM-16) prevê "período máximo nos relatórios", mas o REPORTS_CATALOG (D-29) não define limite. Hoje o relatório por período aceita qualquer intervalo de datas válidas.
- **Risco:** baixo. As consultas somam só os lançamentos da própria loja, com índices que começam por store_id; o custo cresce com os dados da loja, não com o tamanho do intervalo. Exportação tem limite de 20 por minuto.
- **Opções:** (a) manter sem limite; (b) limitar o relatório por período a um número de dias (por exemplo 366) e usar o anual para mais.
- **Recomendação:** (a) por ora, revendo quando houver medição com dados reais.
- **Precisa de decisão do dono:** Não (decidido em D-30)

### G-28 — Achados de imagens de terceiros e avisos baixos do ZAP (lote 6.2)

- **Situação:** RESOLVIDO, 2026-11-19: o dono aceitou (a), (b) e (c), registrado em D-31.
- **(a) `gosu` na imagem oficial do PostgreSQL:** 26 altas e 1 crítica da biblioteca padrão do Go (TLS, URL). O gosu só troca o usuário na partida do contêiner, sem TLS nem rede: PROVÁVEL que não sejam alcançáveis. A correção depende da imagem oficial.
- **(b) `brace-expansion` no npm da imagem do Node:** 6 altas de negação de serviço. É ferramenta de build, fora de produção.
- **(c) ZAP, risco baixo:** `report-uri` obsoleto (mantido porque o Firefox não envia relatório de CSP por `report-to`) e `XSRF-TOKEN` legível pelo JavaScript (desenho do Laravel; leva só o token anti-CSRF).
- **Recomendação:** aceitar (a), (b) e (c) agora e rever a cada atualização das imagens e na escolha da hospedagem (6.6), onde o banco de produção pode nem usar esta imagem.
- **Precisa de decisão do dono:** Não (decidido em D-31)

### G-29 — Valor de estorno ou ajuste que deve gerar alerta (lote 6.3)

- **Situação:** RESOLVIDO, 2026-11-19: opção (a) com R$ 500,00, registrada em D-32. O SECURITY_BASELINE (seção 8) prevê alerta de "estorno ou ajuste acima de um limite a definir". Os outros alertas foram implementados; este não, porque o valor é decisão de negócio.
- **Opções:** (a) um valor fixo por loja (por exemplo R$ 500,00), configurável; (b) um percentual do valor cobrado da OS; (c) não alertar e confiar no relatório e no registro de cada estorno e ajuste.
- **Recomendação:** (a), com o valor escolhido pelo dono.
- **Precisa de decisão do dono:** Não (decidido em D-32; o valor pode mudar por configuração)

### G-30 — Limite do aviso de versão para lojas com vários computadores (lote 6.2)

- **Situação:** RESOLVIDO, 2026-11-19: 300 por minuto, registrado em D-33; o IP real se confere na hospedagem. O endpoint `/versao` aceita 60 pedidos por minuto por IP (D-24). Os testes de navegador, com todo o tráfego de um IP só, estouraram o limite: a resposta 429 é descartada em silêncio e a faixa "Atualizar agora" não aparece naquele momento (tenta de novo na próxima checagem). Numa loja com vários computadores atrás do mesmo IP da internet, o mesmo pode acontecer em horário de movimento.
- **Hoje:** o limite ficou configurável (`TECNOCEL_VERSION_RATE_PER_MINUTE`, padrão 60); o ambiente de teste usa 600.
- **Premissa a conferir:** limite por IP só funciona se o PHP enxergar o IP real do cliente. No ambiente local (Docker ou Podman) o nginx vê o endereço interno da rede dos contêineres, e todos os clientes parecem um só; o mesmo acontece atrás de um proxy de HTTPS sem TrustProxies e X-Forwarded-For configurados. Isso vale também para o limite de login por IP (20 por minuto). Conferir na homologação (DEPLOYMENT.md, seção 7).
- **Recomendação:** primeiro garantir o IP real do cliente na hospedagem; depois subir o padrão do `/versao` para 300 por minuto (o endpoint devolve só o número da versão, sem sessão e com cache de 30 s).
- **Precisa de decisão do dono:** Não (decidido em D-33)

### G-31 — Despesas gerais da loja no lucro (D-38)

- **Situação:** RESOLVIDO em 2026-11-20 pela D-42 (opção b, com vendas avulsas de peças e acessórios). O dono pediu gráficos de "lucro e gastos". O sistema só registra o dinheiro recebido e os custos das OS (peças, mão de obra de terceiros e custo de garantia). Despesas gerais da loja (aluguel, luz, salários, internet) não são registradas, então o gráfico mostra o **resultado bruto** (faturamento − custos das OS), e não o lucro líquido.
- **Opções:** (a) manter o resultado bruto e deixar as despesas gerais fora do sistema; (b) criar um cadastro simples de despesas por mês (descrição, categoria, valor e data), só para administrador, com o lucro líquido = resultado bruto − despesas, no relatório e nos gráficos; (c) importar as despesas de outro sistema.
- **Recomendação:** (b), se o dono quiser o lucro líquido na tela. É uma tabela nova de dado de loja (RLS, `store_id`, auditoria, imutável com estorno como os outros lançamentos) e muda o REPORTS_CATALOG.
- **Precisa de decisão do dono:** Não (D-42)

### G-32 — Pedidos do dono enfileirados depois da D-50 (2026-11-21)

- **Situação:** RESOLVIDO em 2026-11-21: D-50, D-51, D-52, D-53 (câmera e carrinho), D-54 e D-55 feitos. Resta só a eliminação automática da auditoria com mais de 5 anos (antes de 2031-11).
- **D-55, auditoria (FEITA em 2026-11-21; falta só a eliminação automática dos registros com mais de 5 anos, antes de 2031-11):** tela "Auditoria" só para administrador (security_event.view), somente leitura, com filtro por período, usuário e tipo, juntando o que já é gravado (security_events, eventos da OS e os livros de pagamento, venda, despesa e estoque); e passar a registrar o que falta: cliente criado, editado ou excluído, preço, custo, mínimo e código do item do estoque antes e depois, e dados da loja. Sem senha nem dado sensível no registro. Os lotes seguintes já nascem registrando nela.
- **D-51, despesas fixas:** aluguel, internet e afins cadastrados uma vez, com valor e dia do vencimento; o sistema lança a despesa no dia, todo mês; no mês do reajuste anual avisa e o administrador informa o novo valor (ou o percentual), que vale dali em diante, com o histórico guardado. Sem índice buscado na internet.
- **D-52, serviços realizados no relatório:** no lugar da lista agrupada por descrição, uma linha por OS com nome do cliente, modelo do aparelho e item; ao tocar, abre a OS (o que foi feito e, se houver problema na garantia, a abertura do retorno, que já existe). A confirmar no lote: o CSV continua sem dado pessoal.
- **D-53 (câmera feita em 2026-11-21; falta o carrinho):** o dono enviou um prompt de implementação para leitura de código de barras por leitor físico e pela câmera. O leitor físico (USB ou Bluetooth, como teclado) e o código de barras do item entraram na D-50. Faltam: (a) carrinho (venda com vários itens; ler o mesmo código soma; baixa só ao confirmar, numa transação, com chave contra duplo envio); (b) leitura pela câmera, com biblioteca a escolher depois de pesquisa (manutenção, licença, falhas conhecidas, celulares) e com o ajuste mínimo da CSP para WebAssembly, que o dono aprova antes de instalar. Imagem processada só no aparelho. Etiquetas, compras e fornecedores ficam fora.
- **D-54, excluir cliente:** escolhas do dono: cliente sem nenhuma OS é apagado de vez; cliente com OS é anonimizado (nome, telefone e dados pessoais trocados por "Cliente removido"), e as OS e os lançamentos de dinheiro ficam, sem identificar a pessoa; só administrador, com senha recente e motivo, registrado em security_events.
- **Precisa de decisão do dono:** só a biblioteca da câmera e o ajuste da CSP, no lote D-53.

### G-33 — Master único com a área "Lojas de celular" (2026-12-17)

- **Pedido do dono:** um só Master (o dos restaurantes, `SaaS Restaurante\Master`) com a escolha do sistema depois do login: Restaurantes ou Lojas de celular. Na área de lojas: cadastrar cliente novo com o sistema pronto e separado, ver as lojas, entrar para dar suporte e fazer manutenção.
- **Conflita com:** D-07 (operador sem dados de clientes), D-13 e D-23 (só artisan, sem painel nem `platform_admins`) e o escopo do AGENTS.md (painel web da plataforma fora). O pedido do dono reabre essas decisões.
- **Plano:** `docs/plan/MASTER_LOJAS.md`. **Escolhas do dono (2026-12-17):** um banco com RLS; suporte entra sem pedir, sem alterar OS; financeiro, dados dos clientes e configurações só com liberação da loja e só leitura; segundo fator atual do Master; mensalidade definida e cobrada por loja. **Confirmado também:** cada loja é um cliente do Master, permissões por sistema e segundo passo obrigatório para o Tecnocel. Falta registrar as decisões D-79 em diante (fase 0).

## Impacto da decisão multiempresa (G-01)


Status: DECIDIDO pelo dono em 2026-11-13. Conteúdo abaixo é análise (PROVÁVEL até validação técnica e jurídica).

| Área | O que muda | Requisitos |
|---|---|---|
| company_settings (§19) | Vira configuração por loja (store_settings) com FK para a loja; a tabela `stores` nova é necessária por decisão do dono (não consta de §19). Configurações globais da plataforma (nome do produto, G-11) ficam separadas. Fuso e moeda: fixos ou por loja (G-01e). | DB-M01, DB-M04, REQ-M07 |
| users/roles (§9, §19) | Usuário pertence a uma loja (recomendado no MVP: um usuário, uma loja; e-mail único global ou por loja? G-01a). Perfis e matriz valem por loja; catálogo de permissões global. Falta papel do operador da plataforma (cadastrar lojas, suporte): fora do §9, exige decisão (G-01b) e MFA obrigatório. | REQ-M03, REQ-M04, DB-M05, SEC-M04 |
| RLS (§23) | Passa a ser recomendada (G-08). Policies continuam obrigatórias. | SEC-M01, DB-M03, QA-M02 |
| Relatórios (§16) | Sempre dentro da loja; fuso por loja; sem relatório consolidado entre lojas sem pedido (não criar). | REQ-M06, FIN-M01 |
| WhatsApp (§17) | Provável: um número e credenciais por loja (cada loja é a empresa que fala com seu cliente e que responde perante a Meta). Alternativa: um número único da plataforma enviando em nome das lojas (confunde o cliente, risco de bloqueio compartilhado). Cada loja precisa de conta Meta/WABA própria? DESCONHECIDO até consulta ao Meta Developers. Tokens por loja, criptografados; webhook identifica a loja pelo número só após validar assinatura; fila e limites por loja. | REQ-M05, SEC-M02, SEC-M05, SEC-M06 |
| Backups (§24.3, §30) | Backup único cobre todas as lojas: chave e acesso mais críticos; restauração granular de uma loja exige procedimento próprio (restaurar em ambiente isolado e extrair); retenção/eliminação ao encerrar contrato de uma loja. RPO/RTO valem para todas ao mesmo tempo. | SEC-M07, DB-M06, QA-M03 |
| LGPD (§29) | Loja = controladora; Tecnocel = operador (art. 5º, VI e VII da Lei 13.709/2018, a confirmar). Necessário: contrato/termos de operação com cada loja, política de privacidade e termos por loja, base legal e retenção definidas pela loja, canal para direitos dos titulares encaminhado à loja, procedimento de incidente que avisa a loja. Suporte do operador a dados da loja só com autorização e auditoria. Enquadramento final: jurídico. | REQ-M08, SEC-M04, G-15, G-16 |
| Armazenamento/jobs/logs | Caminho de anexos, chaves de cache, filas, jobs e logs carregam o identificador da loja. | SEC-M03, SEC-M05 |
| Escopo (§2.2/§3) | A decisão antecipa "novas unidades", mas o prompt trata unidade física como sub-loja; distinguir loja (empresa/dado isolado) de unidade física dentro da loja continua não resolvido. | G-01 |

Subperguntas abertas de G-01:

- **G-01a:** o mesmo e-mail/usuário pode operar em duas lojas (seletor de loja) ou um usuário por loja? Recomendação: um usuário, uma loja no MVP.
- **G-01b:** quem é o operador da plataforma e quais ações ele pode fazer sobre dados de loja? Recomendação: apenas ciclo de vida da loja e suporte com consentimento e auditoria.
- **G-01c:** número de WhatsApp e conta Meta por loja (recomendado) ou compartilhados?
- **G-01d:** cobrança, planos e onboarding automatizado: fora do escopo até pedido.
- **G-01e:** fuso e moeda: fixos (America/Fortaleza, BRL) ou configuráveis por loja?

## Comparação com as regras do Reparo360

Fontes locais (somente leitura, CONFIRMADO): Reparo360/docs/product/REGRAS_NEGOCIO.md e FLUXOS.md. Stack e modelo (Node/TS, centavos, tenants) diferem; reaproveitar só como regra. Aderência ao prompt do Tecnocel não foi validada pelo dono.

| Regra do Reparo360 | Vale reaproveitar? | Observação para o Tecnocel |
|---|---|---|
| RN-001/002 protocolo único por tenant, UUID interno, protocolo não é credencial | Sim | Alinha com §19 (IDs não autorizam) e DB-M02 |
| RN-003/005/006 transição validada no servidor, evento na mesma transação, controle otimista e idempotência | Sim | Responde a §12 e §20.2 (concorrência, duplicidade) |
| RN-004 motivo obrigatório em cancelamento/reversão | Sim | §12 pede justificativa "quando pertinente"; tornar obrigatória nesses casos (decidir) |
| RN-007 OS encerrada imutável; retorno = nova OS com origem | Sim | Resolve G-02(c) e §40.12 |
| RN-010 a 013 checklist de 4 valores, sem senha, fotos opcionais | Parcial | Checklist não consta do prompt (condições físicas e acessórios sim); não criar sem pedido |
| RN-020/021 natureza do diagnóstico e revisões | Parcial | Não está no prompt; só o histórico de diagnóstico é necessário |
| RN-030/031 centavos inteiros, total calculado no servidor | Sim | Ver G-06; no PostgreSQL usar NUMERIC |
| RN-032 desconto não excede subtotal; limite por papel | Sim | Limite por papel exige decisão |
| RN-033/034/037 orçamento enviado imutável, decisão referencia versão exata | Sim | Responde a §13 |
| RN-035/036 estados do orçamento independentes, validade e expiração | Parcial | Validade/expiração não estão no prompt; decidir (G-02) |
| RN-040 a 042 aprovação remota exige verificação; presencial rotulada | Parcial | Ver G-03; portal do cliente não está no prompt |
| RN-050 a 055 entrega só de pronta, registro de entrega completo, sem documento do cliente | Sim | §11 e §10 (não exigir CPF); RN-052 (testes) não consta no prompt |
| RN-060 a 062 tenant em toda linha, FK composta, tenant da sessão, suspensão sem exclusão | Sim, núcleo da multiempresa | REQ-M01/M02, DB-M01, REQ-M04 |
| RN-070/071 orçado não é faturamento; cada OS conta uma vez | Sim | FIN-010 e G-09 |
| Máquina de estados (11 estados, matriz papel x ação) | Referência | Prompt tem 8 estados; o dono decide se adota estados extras (G-02) |
| Reparo360 não define recebimento nem garantia | Lacuna | Regras financeiras e garantia do Tecnocel precisam ser escritas do zero (G-07, G-13) |

## Plataforma (Master, D-79 a D-84)

| ID | Lacuna | Precisa do dono? |
|---|---|---|
| G-34 | Teste grátis da loja do Tecnocel. No Master, o teste de 7 dias só começa quando o cliente é marcado como "entregue", e essa ação segue fechada para o Tecnocel. Uma loja cadastrada pelo Master recebe hoje a licença `ended` (visto no ponta a ponta local de 2026-12-18). Hoje nada bloqueia por ela (fase 3 só guarda a licença) e a reconciliação do Master que marca `trial_ended` não manda e-mail nem Telegram (conferido em `server/db/subscriptions.ts`), mas a fase 5 não pode ligar o bloqueio antes de decidir quando o teste da loja começa (no cadastro, na entrega ou nunca). | Respondida pelo dono em 2026-12-19: 7 dias a partir do cadastro (D-86) |
| G-35 | Envios automáticos da loja bloqueada por falta de pagamento. A D-86 limita as telas (só "Sua mensalidade" e OS em consulta), e isso foi feito na fase 5 (T-22). As tarefas que rodam sozinhas para a loja, como os avisos e lembretes de WhatsApp agendados, continuam rodando, porque não passam por usuário nem por tela. O critério do plano diz "loja bloqueada não opera". Falta decidir se essas tarefas param enquanto a loja estiver bloqueada. | Respondida pelo dono em 2026-12-19: os avisos param enquanto a loja estiver bloqueada (D-86) |
| G-36 | Loja nova com uma pessoa só. O administrador criado pelo Master nasce só com o papel de administrador e não pode alterar os próprios papéis; o orçamento exige um técnico responsável. Quem trabalha sozinho precisa criar um segundo usuário técnico. Visto em produção na Loja Teste (2026-12-22). | Respondida pela D-94: o administrador pode ser o técnico responsável |

## O que não foi verificado

- Texto vigente do CDC, da Lei 13.709/2018 e da Res. CD/ANPD 15/2024 (nenhum fato legal foi confirmado em fonte oficial nesta tarefa).
- Regras, categorias e preços da Meta/WhatsApp Business Platform.
- Planos e preços da Hostinger e alternativas.
- Aderência do código do Reparo360 às regras citadas (lidos só os documentos, não o código).
