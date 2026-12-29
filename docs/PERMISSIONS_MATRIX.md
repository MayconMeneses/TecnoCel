# Matriz de permissões do Tecnocel

Status: PROPOSTA para a v1, derivada de PROMPT_MESTRE §9, §12, §14 e das decisões D-01 a D-22.
Nada aqui foi executado. Todo teste citado está NOT_RUN até existir código.
Esta matriz é a fonte única. O código (enums `Role` e `Permission`) e este arquivo devem coincidir, e um teste automatizado compara os dois (seção 8).

## 1. Princípios

- **Negar por padrão.** Sem permissão explícita, a Policy devolve `false`. Não existe `Gate::before` que libere tudo e ninguém é superusuário (parecer, item 4).
- **Servidor decide.** Toda rota, ação Livewire, consulta, download e job valida a permissão. Esconder menu não conta como controle (§9).
- **Permissão, não perfil.** O código consulta `can(Permission)`. Nomes de perfil nunca aparecem em Policies.
- **Desvio documentado do §19 (D-19).** Papéis e permissões são enums em código. A tabela `user_roles(user_id, role)` guarda só o papel. Não existem tabelas `roles` e `permissions` na v1. Se o dono pedir papéis editáveis, a troca é localizada, porque as Policies só chamam `can(Permission)`.
- **Loja sempre.** Toda permissão vale dentro da loja do usuário (`store_id` da sessão, D-01). Permissão nunca atravessa lojas.
- **Administrador da plataforma fica fora desta matriz (D-07, D-13).** Ele não é usuário de loja, não tem papel aqui e atua só por comandos artisan sobre a tabela `stores`. Não lê dados de cliente.

## 2. Papéis e acúmulo de funções

Papéis da v1 (G-18a): `admin` (administrador/proprietário), `attendant` (atendente), `technician` (técnico).

- Um usuário pode ter um ou mais papéis em `user_roles`. As permissões efetivas são a **união** dos papéis.
- Restrições de visibilidade (seção 5) valem só se nenhum papel do usuário concede a permissão mais ampla. Exemplo: técnico + atendente enxerga todas as OS e os valores, porque o atendente concede `service_order.view_all` e `service_order.view_values`.
- Mudança de papel invalida as sessões do usuário (parecer, item 4) e gera evento em `security_events`.
- O administrador tem todas as funções, inclusive ser o técnico responsável de uma OS (D-94).
- Uma loja precisa ter ao menos um usuário `admin` ativo. A Action que remove ou desativa o último `admin` falha.
- Apenas `admin` altera papéis. Ninguém altera o próprio papel (evita escalação).

## 3. MFA por permissão efetiva (D-13, T-Fortify, G-05)

- Regra: o MFA (TOTP) é obrigatório para qualquer usuário cuja união de permissões contenha ao menos uma permissão com **MFA=S** na tabela da seção 4. A decisão usa a permissão efetiva, nunca o nome do perfil.
- Como `attendant` e `technician` não recebem permissão MFA=S, só `admin` (ou quem acumular `admin`) exige MFA por padrão. Se alguém ganhar uma permissão MFA=S por outro caminho, o MFA passa a ser exigido automaticamente.
- O cadastro do TOTP é forçado no primeiro acesso. Sem MFA ativo, o middleware `EnsureMfaForAdmins` só deixa acessar a tela de cadastro e o logout.
- Marca **REAUTH=S**: a ação pede confirmação de senha recente (janela proposta de 10 minutos, PROVÁVEL, a confirmar), mesmo com MFA ativo.
- Perda de dispositivo: outro `admin` da loja redefine o MFA, com evento de segurança. Para o administrador único, o operador da plataforma redefine o MFA por comando artisan auditado (D-26, lote 1.6c) (risco residual em THREAT_MODEL.md, T-01).

## 4. Lista de permissões (formato comparável por teste)

Legenda: `S` = concede, `-` = não concede. Colunas: ADM = admin, ATD = attendant, TEC = technician.
Coluna MFA: `S` = permissão administrativa, que torna o MFA obrigatório. Coluna REAUTH: `S` = pede senha recente.
O valor da primeira coluna é o valor do caso do enum `Permission`. O teste lê as linhas entre os marcadores.

<!-- PERM-MATRIX:BEGIN -->
| permissão | ADM | ATD | TEC | MFA | REAUTH |
| --- | --- | --- | --- | --- | --- |
| store.settings.manage | S | - | - | S | S |
| users.manage | S | - | - | S | S |
| users.view | S | - | - | S | - |
| customers.view | S | S | - | - | - |
| customers.manage | S | S | - | - | - |
| customers.delete | S | - | - | S | S |
| service_order.create | S | S | - | - | - |
| service_order.view_all | S | S | - | - | - |
| service_order.view_assigned | S | S | S | - | - |
| service_order.view_values | S | S | - | - | - |
| service_order.assign | S | S | - | - | - |
| service_order.cancel | S | - | - | S | - |
| diagnosis.record | S | - | S | - | - |
| repair.record | S | - | S | - | - |
| parts.record_usage | S | - | S | - | - |
| attachment.upload | S | S | S | - | - |
| attachment.view | S | S | S | - | - |
| quote.draft | S | S | - | - | - |
| quote.view | S | S | - | - | - |
| quote.send | S | S | - | - | - |
| quote.record_decision | S | S | - | - | - |
| quote.revise | S | S | - | - | - |
| payment.record | S | S | - | - | - |
| payment.backdate | S | - | - | S | S |
| payment.refund | S | - | - | S | S |
| financial_adjustment.record | S | - | - | S | S |
| cost.record | S | - | - | S | - |
| cost.void | S | - | - | S | S |
| finance.view | S | - | - | S | - |
| expense.record | S | - | - | S | - |
| expense.void | S | - | - | S | S |
| sale.record | S | S | - | - | - |
| sale.void | S | - | - | S | S |
| stock.view | S | S | - | - | - |
| stock.record | S | S | - | - | - |
| stock.adjust | S | - | - | S | S |
| warranty.view | S | S | S | - | - |
| warranty.return_open | S | S | - | - | - |
| warranty.coverage_decide | S | - | S | - | S |
| whatsapp.send_manual | S | S | - | - | - |
| whatsapp.configure | S | - | - | S | S |
| report.view | S | - | - | S | - |
| report.export | S | - | - | S | S |
| security_event.view | S | - | - | S | - |
| support.release | S | - | - | S | S |
| billing.view | S | - | - | - | - |
| printer.configure | S | S | - | - | - |
<!-- PERM-MATRIX:END -->

Notas por permissão:

- **store.settings.manage:** dados da loja, `store_settings`, consentimentos e textos configuráveis. Configurações nunca reduzem a garantia legal (§15).
- **users.manage:** criar, desativar, excluir (D-92), redefinir senha e MFA, atribuir papéis. REAUTH obrigatório.
- **service_order.view_assigned:** ver as OS cujo técnico atribuído é o próprio usuário. `view_all` amplia para todas as OS da loja.
- **service_order.view_values:** ver qualquer valor monetário da OS (orçado, aprovado, cobrado, pago, saldo). Sem ela, o servidor omite os campos de valor nas consultas, não só na tela.
- **parts.record_usage:** o técnico informa peça, quantidade e descrição (§9). O **custo em dinheiro** da peça é lançado por quem tem `cost.record`. ASSUMIDO: técnico não vê nem digita valores (G-17). Na v1 a permissão fica sem tela nem Action: o administrador lança peças e custos (D-28).
- **payment.record:** pagamento novo, só com orçamento aprovado (D-22), limitado ao saldo, com chave de idempotência. Métodos: dinheiro, Pix, cartão de débito e cartão de crédito (D-21). A data é a hora do servidor.
- **payment.backdate:** pagamento com data retroativa, com motivo e auditoria. Na v1 a recomendação é não expor a opção em tela (parecer, item 7).
- **payment.refund:** estorno é um lançamento novo do tipo `refund`, limitado ao saldo estornável, com motivo.
- **financial_adjustment.record:** desconto pós-aprovação ou acréscimo, assinado, com motivo. Só inserção.
- **cost.record / cost.void:** custo direto da OS. Anulação por par `voided_at/by/reason`, nunca `DELETE`. Com peça do estoque escolhida, lançar baixa e anular devolve (D-100).
- **Link do cliente e comprovante de entrada (D-99, D-101):** sem permissão nova; valem para quem tem `service_order.create` e `service_order.view_all` (administrador e atendente). O técnico não cria link nem colhe assinatura.
- **Etiqueta do aparelho (D-104):** sem permissão nova. Imprimir segue a regra do comprovante de entrada; ligar e escolher o tamanho exige `store.settings.manage` e senha confirmada.
- **Receber e entregar (D-105):** sem permissão nova. Exige `payment.record` para o pagamento e a permissão da entrega, cada uma conferida na sua parte.
- **expense.record / expense.void (D-42):** despesas gerais da loja (aluguel, energia, salários…), só administrador; a data é escolhida e nunca no futuro; anular pede senha recente e motivo.
- **sale.record / sale.void (D-42, D-50):** venda no balcão de peça, acessório ou aparelho celular, sem nota fiscal; pode sair do estoque (baixa automática); administrador e atendente lançam (data do servidor); só o administrador anula, com senha recente e motivo (a anulação devolve ao estoque).
- **customers.delete (D-54):** só o administrador, com MFA, senha recente e motivo. Cliente sem OS, mensagem nem consentimento é apagado; com histórico, é anonimizado ("Cliente removido") e as OS e os lançamentos ficam.
- **security_event.view (D-55):** abre a tela Auditoria inteira (alterações de cadastro, acessos, OS, pagamentos, vendas, despesas e estoque), não só os eventos de segurança; continua só do administrador, com MFA.
- **stock.view / stock.record / stock.adjust (D-50):** administrador e atendente veem o estoque, cadastram itens, dão entrada e mudam preço, mínimo e código de barras; só o administrador ajusta o saldo (perda, quebra, contagem), com senha recente e motivo. O técnico não acessa o estoque.
- **warranty.coverage_decide:** decide "coberto" ou "não coberto" no retorno em garantia, com motivo. Imutável quando o conserto começa (D-03).
- **attachment.view:** inclui o download. O servidor repete a Policy da OS. Cada download gera registro em `security_events`.
- **support.release (D-85, T-21):** vê se o suporte do Master está conectado e libera ou desfaz, uma área por vez, Financeiro, Dados dos clientes e Configurações; cada liberação pede a senha do administrador na hora. O usuário Suporte nunca recebe esta permissão.
- **billing.view (D-86):** abre "Sua mensalidade" (valor, vencimento, situação, prazo do atraso) e o botão de pagar, que pede o link de pagamento ao Master. É a única tela, além das OS em consulta, que a loja bloqueada por falta de pagamento ainda abre. O usuário Suporte nunca recebe esta permissão.
- **printer.configure (D-114):** cadastra a impressora de cupom e liga o computador que imprime. O usuário Suporte nunca recebe esta permissão.
- **report.view / report.export / finance.view:** só `admin`. Relatórios financeiros e de resultado nunca aparecem para atendente ou técnico.

## 5. Regras de visibilidade

1. **Técnico (sem `view_all`) só vê OS atribuída a ele.** OS de outro técnico ou sem técnico: resposta 404 (não 403), para não confirmar a existência.
2. **Técnico não vê valores.** Consulta, resposta Livewire, PDF, exportação, anexo e log omitem orçamento, preços, pagamentos, saldo, custos e totais. A omissão é no servidor (G-17).
3. **Dados pessoais do técnico.** ASSUMIDO (confirmar com o dono): vê nome do cliente e dados do aparelho; não vê telefone, documento nem endereço. O Reparo360 usou o mesmo princípio na bancada.
4. **Atendente** vê todas as OS e valores da própria loja e não vê custos diretos nem relatórios.
5. **Recurso de outra loja:** qualquer identificador de outra loja responde 404 (RLS e Policy, THREAT_MODEL T-03).
6. **Garantia coberta:** o valor ao cliente é zero e nenhum pagamento é aceito (D-03).
7. **Exclusão:** nenhum papel tem permissão de apagar OS, pagamento, evento ou versão de orçamento enviada.

## 6. Transições da OS: quem executa

Fonte: tabela do parecer de arquitetura (itens 5 e 12), mais D-14, D-15 e D-16. O código mantém uma constante de transições (ação, de, para, papéis, motivo obrigatório) e um teste a compara com o bloco abaixo.
Todas as transições passam pelo motor `TransitionServiceOrder`, que trava a linha, valida permissão e estado, checa pré-condições e grava o evento.
Notação das colunas de papel: `S` = pode; `TEC*` = só o técnico atribuído à OS; `-` = não pode. Motivo: `S` = obrigatório.

<!-- TRANSITION-MATRIX:BEGIN -->
| # | ação | de | para | ADM | ATD | TEC | motivo |
| --- | --- | --- | --- | --- | --- | --- | --- |
| 1 | iniciar_diagnostico | recebido | em_diagnostico | S | S | TEC* | - |
| 2 | enviar_orcamento | em_diagnostico | aguardando_aprovacao | S | S | - | - |
| 3 | aprovar_peca_a_obter | aguardando_aprovacao | aguardando_peca | S | S | - | - |
| 4 | aprovar_peca_disponivel | aguardando_aprovacao | em_conserto | S | S | - | - |
| 5 | recusar_orcamento | aguardando_aprovacao | pronto_para_retirada (not_repaired) | S | S | - | - |
| 6 | revisar_orcamento | aguardando_aprovacao | em_diagnostico | S | S | - | - |
| 7 | peca_recebida | aguardando_peca | em_conserto | S | S | TEC* | - |
| 8 | peca_faltante | em_conserto | aguardando_peca | S | - | TEC* | S |
| 9 | novo_defeito | em_conserto | em_diagnostico | S | - | TEC* | S |
| 10 | concluir_servico | em_conserto | pronto_para_retirada (repaired) | S | - | TEC* | - |
| 11 | registrar_entrega | pronto_para_retirada | entregue | S | S | - | - |
| 12 | cancelar | recebido, em_diagnostico | cancelado | S | - | - | S |
| 13 | devolver_sem_conserto | em_diagnostico, aguardando_peca, em_conserto | pronto_para_retirada (not_repaired) | S | S | TEC* | S |
| 14 | voltar_para_conserto | pronto_para_retirada (repaired) | em_conserto | S | - | TEC* | S |
| 15 | garantia_coberta_iniciar_conserto | em_diagnostico (warranty_return coberta) | em_conserto | S | - | TEC* | - |
<!-- TRANSITION-MATRIX:END -->

Detalhes:

- **Iniciar diagnóstico (1, D-39):** o atendente passou a poder iniciar o diagnóstico para lançar o orçamento já na abertura da OS (balcão). Registrar o texto do diagnóstico continua só com administrador e técnico (`diagnosis.record`).
- **Recusar (5, D-14):** um clique, grava só ator e hora. Sem canal, motivo nem passos extras. A versão do orçamento vira `refused` e `outcome = not_repaired` é marcado automaticamente. Desfazer a recusa é uma **nova OS** (D-21).
- **Aprovar (3 e 4, D-05):** o funcionário registra canal (presencial, telefone ou WhatsApp), quem aprovou e a versão aprovada. O cliente não aprova sozinho pelo sistema na v1. Técnico nunca aprova (`quote.record_decision`).
- **Devolver sem conserto (13, D-15):** defeito irreparável ou desistência do cliente depois do início do trabalho. Motivo obrigatório. Sem valor cobrado e sem garantia.
- **Voltar para conserto (14, D-16):** só antes da entrega e só com `outcome = repaired`. Motivo obrigatório. ASSUMIDO: ADM e técnico atribuído executam; atendente não, por ser julgamento técnico. Confirmar com o dono.
- **Entrega (11):** saldo pendente é permitido. Com `repaired`, cria a garantia na mesma transação. Com `not_repaired`, não cria garantia nem valor cobrado. O valor cobrado se fixa na entrega (D-17).
- **Cancelar (12):** barrado se existir pagamento confirmado. De `aguardando_aprovacao` em diante não há cancelamento: o caminho é recusar ou devolver sem conserto.
- **Transição 15:** só existe para OS com `kind = warranty_return` e cobertura `covered`. Pula orçamento e aprovação.
- **`status` nunca é atribuível em massa.** Um teste de arquitetura garante que só o motor escreve esse campo (§12).
- **Concorrência:** `lockForUpdate()` mais `expectedVersion` com resposta 409 em tela desatualizada. Dupla submissão usa `request_key`.

## 7. Quem faz o quê fora das transições

| Operação | Quem pode | Observação |
| --- | --- | --- |
| Registrar pagamento | ADM, ATD | Só após orçamento aprovado, até o saldo (D-22). Sinal após a aprovação é pagamento parcial. |
| Registrar estorno | ADM | MFA, senha recente e motivo. |
| Registrar ajuste financeiro | ADM | MFA, senha recente e motivo. |
| Registrar ou anular custo | ADM | O técnico só informa o uso da peça (`parts.record_usage`). |
| Decidir cobertura de garantia | ADM, TEC | Motivo e autor registrados. Imutável quando o conserto começa. |
| Abrir retorno em garantia | ADM, ATD | Exige OS original entregue e `repaired`, dentro do prazo calculado (G-13, validação jurídica pendente). |
| Anexar fotos | ADM, ATD, TEC | Técnico só em OS atribuída. |
| Ver e baixar anexos | ADM, ATD, TEC | Técnico só de OS atribuída. Download registrado. |
| Ver relatórios e financeiro | ADM | Atendente e técnico não acessam. |
| Exportar relatório | ADM | Senha recente. A exportação é registrada. |
| Enviar mensagem manual de WhatsApp | ADM, ATD | Só com consentimento válido do cliente. |
| Configurar WhatsApp da loja | ADM | Segredos cifrados por loja, nunca exibidos depois de salvos. |
| Gerir usuários e papéis | ADM | MFA e senha recente. |
| Ver eventos de segurança | ADM | Leitura restrita à loja. |
| Criar, suspender ou reativar loja | Operador da plataforma | Só por comando artisan, sem acesso a dados de cliente (D-13). |

## 8. Como o teste automatizado compara com o código

1. O teste lê as linhas entre `PERM-MATRIX:BEGIN` e `PERM-MATRIX:END` e entre `TRANSITION-MATRIX:BEGIN` e `TRANSITION-MATRIX:END`.
2. Falha se o conjunto de casos de `Permission` for diferente do conjunto da primeira coluna.
3. Falha se o mapa papel→permissões do código diferir das colunas ADM, ATD e TEC.
4. Falha se o conjunto de permissões com MFA=S diferir do conjunto marcado como administrativo no código.
5. Falha se a constante de transições diferir do bloco de transições (ação, de, para, papéis, motivo).
6. Para cada permissão e cada papel, gera um teste positivo (quem tem, passa) e um negativo (quem não tem, recebe 403 ou 404). Para cada transição, o mesmo.
7. Testes extras, independentes da tabela:
   - a união de papéis concede a soma das permissões e nada além;
   - técnico não vê OS de outro técnico nem campo de valor, em consulta, Livewire, PDF e anexo;
   - IDs de outra loja respondem 404 em cada rota;
   - ninguém apaga OS, pagamento, evento ou versão enviada;
   - usuário com MFA pendente só alcança o cadastro do TOTP e o logout;
   - mudança de papel derruba as sessões do usuário;
   - nenhum `Gate::before` existe no código (teste de arquitetura).
8. Alterar este arquivo sem alterar o código (ou o contrário) quebra o CI.

## 9. Pontos assumidos que precisam de confirmação do dono

| Ponto | Suposição adotada |
| --- | --- |
| Técnico e dados pessoais do cliente | Vê só o nome. Sem telefone, documento e endereço. |
| Técnico e valores de peças | Informa só peça e quantidade. O custo é lançado por ADM. |
| Quem executa "voltar para conserto" (D-16) | ADM e técnico atribuído. |
| Quem executa "devolver sem conserto" (D-15) | ADM, ATD e técnico atribuído. |
| Janela de "senha recente" | 10 minutos. |
| Pagamento retroativo | Fora da v1 (hora do servidor). A permissão existe, a tela não. |
| Atendente e cancelamento de OS | Não cancela. Só ADM. |
| Segregação de funções (aprovar orçamento, entregar, registrar pagamento) | DECIDIDO (D-27, 2026-11-14): a mesma pessoa pode fazer as três; o autor fica em service_order_events/security_events. |
| Sessão de suporte pelo Master (D-81, D-82) | DECIDIDO, não implementado: vê e corrige cadastros; OS só leitura; sem usuários, estornos, apagar ou exportar clientes, cobrança e WhatsApp; financeiro, dados dos clientes e configurações só com liberação do administrador da loja e só leitura. Quando implementado, entra na seção 4 com o teste. |
