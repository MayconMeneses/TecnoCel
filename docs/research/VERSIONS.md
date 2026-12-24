# VERSIONS — Versões recomendadas e estratégia multiempresa (Fase 0, tarefa E6/E6b)

Data de consulta: 2026-11-13. Legenda: CONFIRMADO (fonte consultada, com data), PROVÁVEL (fonte citada só via resumo ou herdada da E6), DESCONHECIDO (não verificado).
Método E6b: APIs públicas somente leitura: Packagist (repo.packagist.org/p2), endoflife.date, GitHub Advisory Database (api.github.com/advisories), registry.npmjs.org, todas em 2026-11-13.

## 1. Versões e suporte

| Componente | Estável atual | Fim de suporte | Compatibilidade | Fonte | Estado |
|---|---|---|---|---|---|
| PHP 8.5 | 8.5.12 | segurança até 2029-12-31 (ativo até 2027-12-31) | Laravel 13 aceita PHP 8.3 a 8.5 | endoflife.date/php, php.net | CONFIRMADO |
| PHP 8.4 | 8.4.27 | segurança até 2028-12-31 | idem | idem | CONFIRMADO |
| Laravel 13 | 13.42.0 (2026-11-10) | segurança até 2028-03-17 | PHP ^8.3 | Packagist, endoflife.date/laravel | CONFIRMADO |
| Laravel 12 | 12.72.0 | segurança até 2027-02-24 | — | endoflife.date | CONFIRMADO (só ponte) |
| Livewire 4 | 4.4.8 (2026-10-21) | sem data publicada | PHP ^8.1; Laravel ^10 a ^13 | Packagist | CONFIRMADO (fim de suporte DESCONHECIDO) |
| Laravel Fortify | 1.42.0 (2026-10-21) | sem data publicada | PHP ^8.2; Laravel ^11 a ^13 | Packagist | CONFIRMADO |
| Pest | 5.3.5 (2026-10-31) | — | PHP ^8.4 | Packagist | CONFIRMADO |
| Larastan | 3.15.0 (2026-11-11) | — | PHP ^8.2; Laravel ^13 | Packagist | CONFIRMADO |
| Laravel Pint | 1.32.3 (2026-11-11) | — | PHP ^8.3 | Packagist | CONFIRMADO |
| brick/money | 0.15.2 (2026-09-29) | — | Referência apenas: não será usado (D-20, T-01) | Packagist | CONFIRMADO |
| intervention/image | 4.4.1 (2026-10-30) | — | PHP ^8.3 | Packagist | CONFIRMADO |
| spatie/laravel-permission | 8.5.0 (2026-11-06) | — | PHP ^8.3; requisito de Laravel não lido | Packagist | CONFIRMADO (Laravel 13: PROVÁVEL) |
| laravel/sail | 1.70.0 (2026-10-15) | — | Laravel ^9.52.16 a ^13 | Packagist | CONFIRMADO |
| Alpine.js | 3.17.5 | sem data publicada | Livewire 4 costuma embutir o próprio Alpine | registry.npmjs.org | CONFIRMADO (versão); embutido no Livewire: PROVÁVEL |
| Tailwind CSS | 4.3.5 | sem data publicada | requisito de Node não exposto no registro | registry.npmjs.org | CONFIRMADO (versão); Node DESCONHECIDO |
| PostgreSQL 18 | 18.7 | 2030-11-14 | — | endoflife.date/postgresql | CONFIRMADO |
| PostgreSQL 17 | 17.12 | 2029-11-08 | — | idem | CONFIRMADO |
| PostgreSQL 16 | 16.16 | 2028-11-09 | — | idem | CONFIRMADO |
| Node.js 24 (LTS) | 24.22.3 | 2028-04-30 | local v24.20.0 (ENV_CHECK), patch atrasado | endoflife.date/nodejs | CONFIRMADO |
| Node.js 26 (LTS desde 2026-10-28) | 26.13.1 | 2029-04-30 | — | idem | CONFIRMADO |
| Extensões PHP do Laravel 13 | não consultadas | — | laravel.com/docs/13.x/deployment | — | DESCONHECIDO |

Pest 5 exige PHP ^8.4: sem conflito com PHP 8.5; PHP 8.3 não serve ao conjunto.

### Versões efetivas instaladas no lote 1.1 (2026-11-13)

**CONFIRMADO (instalado e testado em 2026-11-13, EV-2026-11-13-01):** o conjunto abaixo roda junto e a suíte de 22 testes passa. Isso confirma a compatibilidade de Laravel 13 com PHP 8.5 e das ferramentas de desenvolvimento com ambos, neste ambiente. Fortify, Livewire e Alpine/Tailwind em uso ainda não foram exercitados (lotes 1.3 e 1.4).

| Componente | Versão efetiva |
|---|---|
| PHP | 8.5.12 |
| Laravel | 13.45.0 |
| Pest / PHPUnit | 5.3.5 / 13.4.5 |
| Larastan / PHPStan | 3.15.0 / 2.3.5 |
| Laravel Pint | 1.32.3 |
| PostgreSQL | 18.7 |
| Node.js (imagem node:24-alpine) | 24.22.3 |
| nginx | stable-alpine (tag móvel; fixar no lote 6) |
| web-auth/webauthn-lib (dependência do laravel/passkeys) | 5.3.17 em 2026-11-24 (era 5.3.12; seis avisos de segurança publicados em 2026-11-17 afetavam versões abaixo de 5.3.13; composer audit sem advisories depois da atualização) |
| symfony/http-kernel, mailer, routing, serializer (dependências do Laravel) | 8.1.12 em 2026-11-26 (eram 8.1.10 e 8.1.11; sete avisos de segurança publicados em 2026-11-25; subiram juntos, só em versão de correção: http-foundation, mime e var-dumper 8.1.12, polyfill-php85 1.44.0, egulias/email-validator 4.0.5; composer audit sem advisories depois da atualização) |
| dompdf/dompdf (D-56, termo de garantia em PDF) | ^3.1.6 (LGPL-2.1; publicada em 2026-07-20; corrige os avisos de segurança abaixo de 3.1.6; composer audit sem advisories em 2026-11-24) |
| zxing-wasm (D-53, leitura pela câmera) | 3.1.6, versão exata (MIT; publicada em 2026-10-19; dependências type-fest e @types/emscripten; npm audit sem advisories em 2026-11-21) |

composer audit e npm audit sem advisories na mesma data.

## 2. Advisories (GitHub Advisory Database, 2026-11-13)

### laravel/framework (linha 13.x)

| GHSA | Severidade e problema | Afetadas | Corrigida | Estado |
|---|---|---|---|---|
| GHSA-f9x3-7vq9-cph6 | crítica: bypass de autenticação no guard de API por token | >=13.0.0 <13.27.0 | 13.27.0 | CONFIRMADO |
| GHSA-5vg9-5847-vvmq | alta: CRLF na regra de e-mail | >=13.0.0 <=13.9.0 | 13.10.0 | CONFIRMADO |
| GHSA-crmm-hgp2-wgrp | média: URL assinada temporária | >=13.0.0 <13.12.0 | 13.12.0 | CONFIRMADO |
| GHSA-5wcm-3v2w-8362 | média: exclusão via relacionamento | 12.45 a <12.68 | 13.27.0 na linha 13 | PROVÁVEL (E6) |
| GHSA-jh5r-qr3c-85q8 | baixa: XSS na página de debug | <12.69 | 13.30.0 na linha 13 | PROVÁVEL (E6) |
| GHSA-63hm-g96r-2m2q | baixa: injeção na saída de tarefas concorrentes (publicada 2026-11-13) | <12.71 | 13.40.0 na linha 13 | PROVÁVEL (E6) |
| GHSA-6rv8-qj5v-p8ch, GHSA-v5ch-g375-82r6 | URL assinada temporária | — | 13.41.0 | PROVÁVEL (E6; a API não os listou) |
| PKSA-nbbk-znnv-3y2b (CVE-2026-142611) | média: validação contornada com chave de array vazia (2026-12-03) | <12.73.0, >=13.0.0 <13.43.0 | 13.43.0 | CONFIRMADO (`composer audit`) |

**Versão mínima segura: laravel/framework >= 13.43.0**; atual 13.46.0 (T-19, 2026-12-10); Guzzle 8.8.1 desde 2026-12-23 (T-25).

### Dependências de passkey (laravel/passkeys)

Avisos de 2026-12-04 e 05 (`composer audit`, CONFIRMADO): `spomky-labs/pki-framework` <1.6.4 (13 avisos), `spomky-labs/cbor-php` <3.4.3 (1) e `web-auth/webauthn-lib` >=5.3.14 <5.3.18 (1). Atual: 1.6.5, 3.5.0 e 5.3.18 (T-17; o primeiro subiu em 2026-12-23, T-25). Passkeys desligadas no Fortify (T-06).

### nesbot/carbon

Avisos de 2026-12-10 (`composer audit`, CONFIRMADO): CVE-2026-141398 e CVE-2026-140253, médias, até 3.15.1. Atual: 3.15.2 (T-18).

### livewire/livewire

| GHSA | Severidade | Afetadas | Corrigida |
|---|---|---|---|
| GHSA-mhf7-xp6r-6qrc | média (2026-10-23) | >=4.3.0 <4.4.8 | 4.4.8 |
| GHSA-g3hc-697w-wm82 | média (2026-09-02) | série 3 até 3.8.2 | 3.8.3 |
| GHSA-29cq-5w36-x7w3 | crítica (2025-07-17) | 3.x <3.6.4 | 3.6.4 |
| GHSA-f3cx-396f-7jqp | alta (2024-10-08) | 3.x <3.5.2 | 3.5.2 |

Todos CONFIRMADOS. **Versão mínima segura: livewire/livewire >= 4.4.8.** O histórico mostra falhas frequentes: manter atualizado e rodar composer audit no CI.

### laravel/fortify
Só GHSA-6w4v-qr4m-97gg (alta, 2022), afeta <1.11.1. CONFIRMADO.
Avisos vistos em 2026-12-23 (`composer audit`, CONFIRMADO): PKSA-xnd2-hds3-4npr (média, <1.44.0) e PKSA-z1cq-bhzt-f8td (baixa, <1.45.0). **Mínima segura: 1.45.0**, em uso (T-25).

### Symfony, Guzzle, commonmark e phpdotenv
Avisos vistos em 2026-12-23: mínimas seguras na linha usada são Symfony 8.1.15, Guzzle 8.8.1, commonmark 2.11.1 e phpdotenv 5.8.1. Em uso (T-25); `composer audit` sem avisos na mesma data.

### alpinejs (npm)
Nenhum advisory retornado. CONFIRMADO na consulta; ausência na base não prova ausência de falhas.

### Sem verificação (DESCONHECIDO)
Advisories de PHP 8.5.x, PostgreSQL 18.x, Node, Tailwind, Pest, intervention/image, spatie/laravel-permission. Mitigação: composer audit e npm audit no CI.

## 3. Recomendação de conjunto

- PHP 8.5 (8.5.12 ou superior).
- laravel/framework ^13.43 (mínimo 13.43.0).
- livewire/livewire ^4.4.8; série 3 descartada.
- laravel/fortify ^1.42 como candidato a autenticação/2FA; decisão final na fase de autenticação.
- Dev: pestphp/pest ^5.3, larastan/larastan ^3.15, laravel/pint ^1.32.
- brick/money: NÃO será usado (D-20, T-01). O dinheiro usa classe Money própria em centavos inteiros, sem dependência.
- intervention/image ^4.4 só se houver upload de imagens.
- spatie/laravel-permission ^8.5 só se as Policies não bastarem; confirmar compatibilidade com Laravel 13 antes.
- laravel/sail ^1.70 só se o D-10 escolher Sail.
- Tailwind CSS ^4.3.5; Alpine via Livewire 4 (conferir).
- Node.js 24 LTS (24.22.3+) para build; atualizar o v24.20.0 local.
- PostgreSQL 18 (18.7, suporte até 2030-11-14); 17 como recuo. SCRAM-SHA-256.
- Versões travadas em composer.lock e package-lock.json.


## 4. Multiempresa em Laravel + PostgreSQL (D-01, D-08)

Comparação conceitual, sem fonte oficial consultada (PROVÁVEL).

| Opção | Prós | Contras |
|---|---|---|
| A. Banco único, `store_id` + escopo global + Policies | Simples, barato, escala para dezenas de lojas | Esquecer o escopo (consulta crua, job, relatório) vaza dados |
| B. RLS do PostgreSQL | Barreira no banco mesmo se o código falhar | Dono das tabelas ignora RLS sem FORCE; BYPASSRLS e superusuário ignoram; contexto por transação (`SET LOCAL`); cuidado com pooler |
| C. Pacotes (stancl/tenancy, spatie/laravel-multitenancy) | Troca de contexto e filas prontas | Mais dependências; licença, manutenção e advisories: DESCONHECIDO |
| D. Banco/schema por loja | Isolamento forte | Operação e migrações pesadas |

**Recomendação (conforme D-08):** A mais B já na v1. Trait de modelo com escopo global, `store_id` não nulo (D-01), FKs e índices compostos iniciados por `store_id`, Policies, jobs carregando `store_id`. RLS com papel da aplicação sem BYPASSRLS e não dono das tabelas, `FORCE ROW LEVEL SECURITY`, `SET LOCAL` em toda transação. Pacotes de tenancy: não adotar. RLS não substitui Policies.
Testes obrigatórios: usuário da loja X não lê, altera nem lista dados da loja Y por rota, Livewire (IDs e propriedades públicas adulterados), fila, exportação e relatório. D-07: o admin da plataforma não acessa dados de clientes.

## 5. Pendências (DESCONHECIDO)

1. Extensões PHP exigidas pelo Laravel 13 (a imagem do lote 1.1 sobe e passa a suíte; lista oficial não consultada).
2. Requisito de Node do Tailwind 4.3.5; se o Livewire 4 empacota o Alpine.
3. Requisito de Laravel e advisories de spatie/laravel-permission e intervention/image.
4. Advisories de PHP, PostgreSQL, Node, Tailwind e Pest.
5. Datas de fim de suporte de Livewire, Fortify, Alpine e Tailwind (sem política publicada).
6. GHSA do Laravel marcados PROVÁVEL (13.30.0, 13.40.0, 13.41.0): conferir páginas individuais.
