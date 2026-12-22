# Plano de testes do Tecnocel

Plano da Fase 0 (§35, §40 e §20-21 do PROMPT_MESTRE, decisões D-01 a D-22 e T-01 a T-12). Ainda não existe código: todo teste abaixo é PLANEJADO e todo resultado está em NOT_RUN. As evidências ficam em [TEST_EVIDENCE.md](TEST_EVIDENCE.md); a matriz dos 30 critérios de aceitação está em [testing/ACCEPTANCE_MATRIX.md](testing/ACCEPTANCE_MATRIX.md); o plano de lotes que usa estes gates está em [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md).

Marcas: CONFIRMADO = vem do prompt ou de decisão do dono. PROVÁVEL = conhecimento prévio sobre Laravel, PostgreSQL e pacotes, sem fonte consultada hoje. DESCONHECIDO = precisa de verificação antes de fixar. Nomes de arquivos de teste são propostas de organização, não arquivos existentes.

## 1. Estados do resultado

Todo gate termina em um destes estados (regra 14 do AGENTS global). BLOCKED e NOT_RUN não são aprovação.

| Estado | Significado |
| --- | --- |
| PASS | O comando rodou e a saída (código de saída e asserções) foi observada e registrada. |
| FAIL | O comando rodou e falhou, ou a asserção não se sustentou. Gate crítico em FAIL impede "pronto" (regra 15). |
| BLOCKED | Não pôde rodar por falta de decisão, recurso ou credencial (por exemplo conta Meta real, parecer jurídico). Registrar o que falta. |
| NOT_RUN | Ainda não foi executado. É o estado inicial de tudo. |

## 2. Regras que valem para todos os testes

1. **Banco real, papel certo.** Testes de banco rodam contra PostgreSQL real, conectados como `tecnocel_app` (sem superusuário, sem BYPASSRLS, não dono). Nunca como `tecnocel_owner` nem como o superusuário do contêiner: como dono, tudo passa sem a RLS valer (T-02).
2. **Sem mock do banco nos testes de RLS e de isolamento.** Eloquent, conexão e transação são reais. Mock só em fronteira externa (gateway do WhatsApp, relógio).
3. **`DatabaseTruncation` nos testes de RLS.** `RefreshDatabase` envolve cada teste numa transação e mistura os contextos de `SET LOCAL` (PROVÁVEL). Os demais testes de funcionalidade podem usar `RefreshDatabase` desde que não toquem em contexto de RLS.
4. **Preparação por papel dono, uso por papel app.** Migrations e tabelas auxiliares de teste (por exemplo uma tabela-sonda com `store_id`) são criadas pela conexão `tecnocel_owner` no preparo; a execução das asserções usa `tecnocel_app`.
5. **Dados sintéticos e segredo fictício.** Nenhum dado pessoal real, nenhum token real, nenhum `.env` de produção. Fábricas geram nomes, telefones e IMEIs falsos.
6. **Rede externa proibida.** Nenhum teste chama a Meta, SMTP ou internet. WhatsApp usa `FakeGateway` e webhooks assinados de simulação. Teste de conta real é gate BLOCKED até haver credenciais (D-09).
7. **Tempo controlado.** Testes de fuso e de virada de mês congelam o relógio (`Carbon::setTestNow`). Fuso de exibição `America/Fortaleza`, armazenamento em UTC (T-11).
8. **Falha se corrige pela causa.** Proibido enfraquecer, pular, apagar ou "ajustar o esperado" para passar (§34). Teste instável é defeito a investigar, não é repetido até passar. Falha preexistente é relatada à parte da introduzida.
9. **Cada correção de erro cria ou atualiza teste de regressão** (§34, QA-035), antes de dar o erro por resolvido.
10. **Nome antigo da loja.** Um teste de higiene falha se qualquer grafia do nome antigo aparecer no repositório. O padrão é montado por concatenação dentro do teste, que se exclui da própria varredura, para o arquivo de teste não violar a regra que verifica.
11. **Dados de teste de duas lojas.** Todo teste de isolamento cria pelo menos a loja A e a loja B, com usuários e registros em ambas.
12. **Interface visual não é prova** (§35). Captura de tela só complementa um teste automatizado ou uma verificação por comando.

## 3. Estratégia por camada

Pastas conforme §7 (QA-033): `tests/Unit`, `tests/Feature`, `tests/Browser` e `tests/Security`. Testes de arquitetura ficam em `tests/Unit/Architecture` e os de RLS em `tests/Security/Rls`.

| Camada | O que cobre | Ferramenta | Banco | Roda quando |
| --- | --- | --- | --- | --- |
| **Unit** | `Money` (soma, percentual, arredondamento, rateio, entrada pt-BR), tabela de transições, validações puras, cálculo de datas | Pest | não usa | todo lote |
| **Feature** | Actions e rotas com HTTP real: autorização, regras de negócio, financeiro, garantia, filas, webhooks | Pest + Laravel | PostgreSQL real, `tecnocel_app` | todo lote |
| **Livewire** | Componentes sem navegador: validação, chamada da Action, propriedades `#[Locked]` adulteradas, reautorização por Policy | `Livewire::test()` | idem | lotes com tela |
| **Arquitetura** | `Domain` não importa `Livewire` nem `Http`; só o motor escreve `status`; `DB::raw/select/statement` e `withoutGlobalScopes` só em classes autorizadas; sem `Gate::before`; sem `float`, `floatval`, `round(` em `Finance` e `Quotes` | Pest `arch()` | não usa | todo lote |
| **RLS e banco** | Os 11 testes de RLS (seção 5), catálogo (RLS forçada em toda tabela com `store_id`), papéis, FKs compostas, gatilhos de imutabilidade, CHECKs, funções `SECURITY DEFINER` | Pest em `tests/Security/Rls` | PostgreSQL real, `DatabaseTruncation` | a partir do lote 1.2 e em todo lote que cria tabela |
| **Segurança** | IDOR/BOLA, mass assignment, CSRF, XSS, injeção, escalação de privilégios, upload malicioso, webhooks falsos e replay, vazamento em logs | Pest em `tests/Security` | idem | a partir do lote 1.2; regressão por ameaça |
| **Navegador** | Só fluxos críticos: login com MFA, abrir OS até a entrega, telas em 375, 768 e 1280 px sem rolagem horizontal | Pest browser ou Dusk (compatibilidade com PHP 8.5 DESCONHECIDA; Dusk é o recuo) | idem | fim de lote com tela, gates de fase |
| **Qualidade estática** | Tipos e estilo | Larastan (nível 6, sobe depois) e Pint com `--test` | não usa | todo lote |
| **Higiene** | 300 linhas por arquivo, nome antigo, coluna de senha de aparelho, `.env` versionado, tabela nova sem RLS | Pest + script | catálogo no banco | todo lote |
| **Dependências e segredos** | CVEs e GHSA, segredos em arquivos e histórico | `composer audit`, `npm audit`, gitleaks | não usa | todo lote; antes de fixar versões |
| **Sistema (Fase 6)** | ZAP baseline (DAST), Trivy (imagem), restauração de backup, rollback | ZAP, Trivy, scripts | homologação | Fase 6 |

Fora do plano: SonarQube e SBOM (peso, T-10), CI hospedado (só quando o dono pedir; o Postgres do CI usa `tecnocel_app`).

## 4. Gates por lote (todo lote, sem exceção)

Antes de dar um lote por concluído (Definition of Done, §35):

1. Suíte completa passa no PostgreSQL real com `tecnocel_app` (uma rodada completa por lote coerente de mudanças; durante o trabalho vale rodar só o subconjunto afetado).
2. `pint --test` e Larastan sem erro novo.
3. Testes de arquitetura e de higiene passam (inclui limite de 300 linhas, sem float em dinheiro, sem nome antigo).
4. `composer audit` e `npm audit` sem vulnerabilidade crítica ou alta sem tratamento; gitleaks sem segredo.
5. Revisão de segurança do §20.2 registrada em TEST_EVIDENCE.md: SQL Injection, XSS, CSRF, IDOR, BOLA, mass assignment, SSRF, path traversal, autenticação, autorização, escalação, segredos, lógica financeira, identificadores, concorrência, duplicidade, exceções, dados pessoais. Item não aplicável é dito, não omitido.
6. Teste de isolamento entre lojas A e B para toda rota, Action ou consulta nova.
7. Regressão: testes dos lotes anteriores seguem passando; o que quebrar é corrigido pela causa (§34).
8. Documentos afetados atualizados (matriz de permissões, esquema, rastreabilidade, PROJECT_STATUS) e evidência registrada.
9. Registro conforme §20.3: o que foi verificado, encontrado, corrigido, quais testes rodaram, riscos restantes e o que não pôde ser verificado. Nunca "livre de vulnerabilidades".

## 5. Os 11 testes de RLS (Fase 1, lote 1.2 em diante)

Fonte: parecer de arquitetura e T-02. Todos PROVÁVEL até rodar no PostgreSQL escolhido.

| # | Teste | Pass quando |
| --- | --- | --- |
| RLS-01 | Sem contexto de loja | `SELECT` devolve 0 linhas e `INSERT` falha |
| RLS-02 | Contexto A | Não lê, altera nem apaga linhas de B; `INSERT` com `store_id` de B é recusado (`WITH CHECK`) |
| RLS-03 | Catálogo | Toda tabela com coluna `store_id` tem RLS ativa e forçada; tabela nova sem RLS quebra o teste; exceções só na lista P3 explícita |
| RLS-04 | Papel da aplicação | `tecnocel_app` não é superusuário, não tem BYPASSRLS e não é dono (`pg_roles`, `pg_class`) |
| RLS-05 | Vazamento de contexto | O contexto não persiste entre duas requisições na mesma conexão, nem após commit, rollback ou exceção |
| RLS-06 | Jobs | Sem contexto o job falha; com a loja A nunca enxerga B |
| RLS-07 | Funções `SECURITY DEFINER` | `search_path` fixo e EXECUTE mínimo; só as cinco funções listadas por nome (D-95, D-96) |
| RLS-08 | FKs compostas | Ligar registro da loja A a pai da loja B é barrado pelo banco |
| RLS-09 | Consulta crua | `DB::select` sem filtro, como app, devolve só a loja atual |
| RLS-10 | IDOR | Usuário da loja X contra IDs da loja Y por rota, Livewire, download, relatório e fila: 404 ou vazio |
| RLS-11 | Restauração | Backup restaurado mantém a RLS ativa (Fase 6) |

Complementos: views com `security_invoker = on` respeitam a RLS (exige PostgreSQL 15 ou mais novo, PROVÁVEL); `tecnocel_app` não faz `UPDATE/DELETE/TRUNCATE` nas tabelas imutáveis; gatilho de bloqueio de mutação dispara. Alguns testes só ganham tabelas reais a partir do lote 1.3 (RLS-03, RLS-07, RLS-08); no lote 1.2 rodam sobre tabela-sonda criada pelo papel dono.

## 6. Gates por fase

Cada item tem ID para o registro em TEST_EVIDENCE.md. Item crítico reprovado bloqueia a fase (regra 15). "Crítico" está marcado com (C).

### Fase 1 — Fundação

| ID | Gate |
| --- | --- |
| G1-01 (C) | RLS-01 a RLS-10 passam; RLS-11 fica para a Fase 6 |
| G1-02 (C) | IDOR entre lojas em clientes, por HTTP e por Livewire |
| G1-03 (C) | MFA forçado para quem tem permissão administrativa; usuário com MFA pendente só alcança cadastro do TOTP e logout |
| G1-04 (C) | Matriz de permissões em PERMISSIONS_MATRIX.md igual ao código; positivo e negativo por permissão e papel |
| G1-05 (C) | `composer audit` e `npm audit` sem crítica ou alta sem tratamento |
| G1-06 | Testes de arquitetura passam |
| G1-07 | Higiene: 300 linhas, sem float em dinheiro, nome antigo, coluna de senha de aparelho |
| G1-08 | Telas sem rolagem horizontal em 375 px (e conferidas de 320 a 1920 px) |
| G1-09 (C) | Comandos de plataforma (D-13) auditados em `security_events`; senha temporária exibida uma vez, fora de logs; sem rota HTTP de plataforma |
| G1-10 (C) | Banco sem porta publicada no host; só rede interna do compose; SCRAM-SHA-256 |
| G1-11 | CSP em Report-Only com endpoint de relatório; estratégia do Alpine decidida (T-12) |
| G1-12 (C) | gitleaks sem segredo; `.env` fora do repositório |

### Fase 2 — Assistência

| ID | Gate |
| --- | --- |
| G2-01 (C) | Constante de transições igual a PERMISSIONS_MATRIX.md (bloco TRANSITION-MATRIX) e ao fluxo documentado |
| G2-02 (C) | Duas transições simultâneas na mesma OS: uma vence, a outra recebe 409; duplo clique idempotente |
| G2-03 (C) | Versão de orçamento enviada não aceita `UPDATE/DELETE` nos itens e no valor (gatilho) |
| G2-04 (C) | Técnico não aprova nem recusa orçamento |
| G2-05 | Recusar leva a `pronto_para_retirada` com `outcome = not_repaired` em uma ação, gravando só ator e hora (D-14) |
| G2-06 | Devolver sem conserto (D-15) e voltar para conserto (D-16) exigem motivo e respeitam origem e destino |
| G2-07 (C) | Upload malicioso: poliglota, bomba de pixels, EXIF e GPS removidos, extensão falsa |
| G2-08 (C) | Anexo de outra loja devolve 404; URL temporária expirada devolve negado |
| G2-09 (C) | `service_order_events` somente inserção (REVOKE e gatilho) |
| G2-10 (C) | Técnico só vê OS atribuídas e não vê valores nem telefone, em consulta, Livewire, PDF e anexo |

### Fase 3 — Financeiro e garantias

| ID | Gate |
| --- | --- |
| G3-01 (C) | Pagamento parcial e estorno corretos (EX-01 e EX-02 de FINANCIAL_RULES.md) |
| G3-02 (C) | Duplo clique não cobra duas vezes (chave de idempotência) |
| G3-03 (C) | `UPDATE/DELETE` em pagamento negados pelo banco |
| G3-04 (C) | Estorno acima do saldo estornável recusado; pagamento acima do saldo recusado (EX-07) |
| G3-05 (C) | Fórmulas contra fixtures calculadas à mão (EX-01 a EX-09), incluindo fronteira de mês e de fuso (23h30 virando o dia) |
| G3-06 | Retorno coberto: valor ao cliente zero, nenhum pagamento aceito, custo aparece como custo de garantia (D-03) |
| G3-07 (C) | Nenhum float no código de dinheiro (teste de arquitetura) |
| G3-08 (C) | Pagamento antes da aprovação do orçamento recusado (D-22) |
| G3-09 | Datas de garantia guardadas separadamente. Prazo legal: BLOCKED até o parecer jurídico (G-13) |

### Fase 4 — WhatsApp

| ID | Gate |
| --- | --- |
| G4-01 (C) | Sem consentimento não envia; consentimento revalidado na hora do envio |
| G4-02 (C) | Assinatura inválida (`X-Hub-Signature-256`) é rejeitada; loja resolvida só depois de validar |
| G4-03 (C) | Webhook repetido não duplica efeito |
| G4-04 (C) | Dois workers enviam uma só vez (trava condicional) |
| G4-05 (C) | Token do WhatsApp fora de logs, respostas e navegador; cifrado por loja |
| G4-06 (C) | Loja A não enxerga contas, templates, mensagens nem webhooks da loja B |
| G4-07 | Opt-out respeitado; replay de webhook antigo rejeitado |
| G4-08 | Job sem contexto de loja falha |
| G4-09 | Teste com conta Meta real: BLOCKED até haver credenciais, verificação de negócio e custo confirmado (D-09) |

### Fase 5 — Relatórios

| ID | Gate |
| --- | --- |
| G5-01 (C) | Totais conciliam com os livros `payments` e `service_order_costs` |
| G5-02 (C) | Cada OS conta uma vez por indicador; data do evento correta para cada indicador |
| G5-03 (C) | Relatório da loja A nunca inclui B |
| G5-04 | Virada de mês, de ano e de fuso |

### Fase 6 — Auditoria e produção

| ID | Gate |
| --- | --- |
| G6-01 (C) | Os 19 cenários de THREAT_MODEL.md executados com hipótese, resultado, correção, regressão e revalidação (§21) |
| G6-02 | ZAP baseline sem achado alto |
| G6-03 | Trivy da imagem sem crítica ou alta sem tratamento |
| G6-04 | CSP em bloqueio depois de Report-Only limpo |
| G6-05 (C) | Restauração de backup independente em ambiente separado, com RLS-11, medindo RPO de 1 h e RTO de 4 h (objetivos, §30) |
| G6-06 | Restauração granular de uma loja (QA-M03) |
| G6-07 | Ensaio de rollback de atualização |
| G6-08 | Procedimento de incidente existe e foi ensaiado em mesa |
| G6-09 (C) | Os 30 critérios de §40 fechados na matriz com evidência |
| G6-10 | Smoke test pós-implantação em homologação |
| G6-11 (C) | Nenhuma vulnerabilidade crítica ou alta conhecida sem tratamento ou aceite formal do risco |

## 7. Ameaças e testes de regressão

Os 19 cenários de [THREAT_MODEL.md](THREAT_MODEL.md) (TM-01 a TM-19, que não se confundem com as decisões T-xx de TECHNICAL.md) viram testes em `tests/Security` conforme o lote que cria a superfície. Cada cenário segue o ciclo do §21: hipótese, superfície, impacto, teste autorizado em ambiente próprio, resultado, correção, regressão, revalidação.

| Ameaça | Teste planejado (em tests/Security) | Primeiro lote |
| --- | --- | --- |
| Roubo de conta, força bruta, sessão | `Auth/LockoutTest`, `Auth/SessionRegenerationTest`, `Auth/MfaTest` | 1.4 |
| IDOR e BOLA | `Isolation/<recurso>IdorTest` por recurso | 1.2 e cada lote com recurso novo |
| SQL Injection | `Injection/RawQueryTest` (raw só em Reports, com `store_id`) | 1.2 |
| XSS | `Xss/OutputEscapingTest` em campos livres (observações, nomes) | 1.6 |
| CSRF | `Csrf/StateChangingRoutesTest` | 1.4 |
| Mass assignment | `MassAssignment/GuardedFieldsTest` (`store_id`, `status`, `outcome`) | 1.2 |
| Escalação de privilégios | `Permissions/EscalationTest` | 1.5 |
| Upload malicioso e acesso a arquivos | `Upload/*Test`, `Files/SignedUrlTest` | 2.3 |
| Manipulação financeira, alteração de status | `Finance/TamperingTest`, `ServiceOrders/StatusTamperingTest` | 2.2 e 3.2 |
| Webhook falso e replay | `WhatsApp/SignatureTest`, `WhatsApp/ReplayTest` | 4.3 |
| Vazamento de dados | `Leaks/LogRedactionTest` (sem senha, token, telefone em log) | 1.4 |
| Negação de serviço | `Dos/ThrottleTest` (limites por usuário e IP) | 1.4 |
| Dependências e credenciais | `composer audit`, `npm audit`, gitleaks | 1.1 |
| Abuso por plataforma e jobs | `Platform/NoCustomerDataTest`, `Jobs/ContextRequiredTest` | 1.3 e 4.4 |

## 8. Como os testes serão executados

Comandos propostos (PROVÁVEL; dependem do lote 1.1 e de o Docker estar ligado pelo dono). Todos rodam dentro dos contêineres porque PHP, Composer e psql não existem na máquina (ENV_CHECK.md).

- Suíte: `docker compose exec app composer test` (script que roda Pest com o banco `tecnocel_test` e o papel `tecnocel_app`).
- Estilo e tipos: `composer lint` (Pint `--test`) e `composer stan` (Larastan).
- Higiene: `composer hygiene` (limite de linhas, nome antigo, float) e a suíte de arquitetura.
- Dependências: `composer audit` e `npm audit`.
- Segredos: gitleaks em modo diretório até o repositório existir. `git init` e commits só por pedido do dono.

Se o Docker não estiver ligado, o gate fica BLOCKED (e não NOT_RUN silencioso), com o motivo registrado.

**Banco de teste zerado antes da rodada completa (2026-11-21).** Os testes não apagam o que gravam nos livros somente inserção (vendas, estoque, pagamentos, eventos), então os dados sintéticos do `tecnocel_test` se acumulavam entre rodadas; na rodada da D-50 a lista de usuários da loja de teste estourou a memória (UsersLivewireTest). A rodada completa no Podman é `sh scripts/podman/gates.sh` (já zera o banco de teste antes) e `sh scripts/podman/gates-browser.sh` (navegador). Para zerar à mão: `sh scripts/podman/reset-test-db.sh` (Podman) ou `sh scripts/wsl/reset-test-db.sh` (sem Docker). O script tem o nome do banco fixo (`tecnocel_test`, conferido antes de apagar), apaga o esquema `app_private` que o `migrate:fresh` não alcança e roda as migrações de novo. O banco de desenvolvimento não é tocado. No meio do trabalho, o subconjunto afetado pode rodar sem zerar.

## 9. O que os testes não provam (§20.3)

Passar nos testes não prova ausência de vulnerabilidades. Ficam sem cobertura automatizada: comportamento real em iOS e Android (HEIC, teclado, toque), entrega de mensagem pela Meta, qualidade da conta e limites de envio, jurídico (CDC, LGPD), desempenho sob carga e hospedagem final (D-11). Cada um entra no registro como "não verificado" até haver evidência.

## 10. Pendências e desconhecidos

1. Compatibilidade de Pest 5, Larastan 3, Pint, Fortify e Livewire 4 com Laravel 13 e PHP 8.5: VERSIONS.md traz as versões, mas a execução real está NOT_RUN. Verificar no lote 1.1.
2. Teste de navegador: Pest browser ou Dusk com PHP 8.5, DESCONHECIDO.
3. Comportamento de `after_commit` com fila `database` no Laravel 13, DESCONHECIDO (afeta G4-04).
4. Lista justificada de exceções ao limite de 300 linhas (migrations e arquivos gerados) nasce no lote 1.1.
5. Lista de rotas esperadas para provar o critério 28 (escopo) nasce no lote 1.1 e cresce por lote.
