# Tecnocel

Sistema comercial multiempresa de loja de celular (venda e conserto), com foco inicial na assistência técnica: ordens de serviço, orçamento, aprovação, entrega, financeiro, garantia, WhatsApp e relatórios. Cada loja tem os dados isolados das demais.

> **Situação atual:** em uso por um cliente. Não publicamos neste repositório dados nem acesso ao ambiente do cliente.

Estado do projeto: [docs/PROJECT_STATUS.md](docs/PROJECT_STATUS.md).

## Stack

PHP 8.5, Laravel 13, PostgreSQL 18, Node 24 LTS (só ferramentas de frontend), Pest, Larastan e Pint. Tudo roda em contêineres (Docker Desktop); não é preciso instalar PHP, Composer nem PostgreSQL na máquina.

## Subir o ambiente do zero (um comando)

Pré-requisito: Docker Desktop ligado.

~~~powershell
powershell -ExecutionPolicy Bypass -File scripts/setup.ps1
~~~

No Linux ou macOS: `sh scripts/setup.sh`.

O script cria `.env`, `.env.db` e `.env.owner` a partir dos modelos `*.example`, com segredos aleatórios (se algum deles já existir, mantém os atuais), e executa `docker compose up -d --build --wait`. Na primeira subida o contêiner `app` instala as dependências do Composer, o banco cria os papéis e os bancos `tecnocel` e `tecnocel_test`, e o serviço `migrate` aplica as migrations nos dois bancos. Ao final, a aplicação responde em <http://localhost:8080> e a rota de saúde em <http://localhost:8080/up>.

Para instalar as dependências do frontend e gerar o build:

~~~powershell
docker compose exec node sh -c "npm install && npm run build"
~~~

### Serviços

| Serviço | Função |
| --- | --- |
| `app` | PHP-FPM 8.5; conecta ao banco como `tecnocel_app` |
| `web` | nginx; única porta publicada: `127.0.0.1:8080` |
| `db` | PostgreSQL 18, SCRAM-SHA-256, sem porta publicada (só a rede interna do compose) |
| `worker` | fila (driver `database`) |
| `scheduler` | tarefas agendadas |
| `migrate` | migrations como `tecnocel_owner`; roda e termina |
| `node` | ferramentas de frontend |

`vendor` e `node_modules` ficam em volumes nomeados do Docker; as pastas de mesmo nome na pasta do projeto são só pontos de montagem vazios.

### Papéis do banco

- `tecnocel_owner`: dono dos objetos e das migrations. A credencial só existe no serviço `migrate`.
- `tecnocel_app`: usado pela aplicação e pelos testes; sem superusuário, sem BYPASSRLS e sem ser dono de nada.
- `tecnocel_backup`: leitura para backup, fora da aplicação.

Detalhes em [docs/database/07-papeis-rls-funcoes.md](docs/database/07-papeis-rls-funcoes.md).

## Rodar os testes e as verificações

Os comandos abaixo rodam no contêiner `app` (a suíte conecta ao banco `tecnocel_test` como `tecnocel_app`).

~~~powershell
docker compose run --rm platform php artisan test     # suíte completa (Pest), com os testes que exigem o dono
docker compose exec app php artisan test              # mesma suíte sem a credencial do dono (esses testes ficam NOT_RUN)
docker compose exec app vendor/bin/pint --test        # estilo
docker compose exec app vendor/bin/phpstan analyse    # Larastan
docker compose exec app composer audit                # vulnerabilidades PHP
docker compose exec node npm audit                    # vulnerabilidades JS
docker run --rm -v "${PWD}:/repo" zricethezav/gitleaks:latest dir /repo --config /repo/.gitleaks.toml --no-banner
~~~

Os resultados de cada execução ficam registrados fora do repositório público.

## Migrations

~~~powershell
docker compose run --rm migrate
~~~

## Segurança do ambiente

- `.env`, `.env.db`, `.env.owner` e `.env.backup` nunca são versionados (`.gitignore` e `.dockerignore`) e os contêineres `app`, `worker` e `scheduler` enxergam `.env.db` e `.env.owner` como arquivos vazios.
- O PHP roda sem root no contêiner (`www-data`). A CSP está em bloqueio, também nas respostas de erro.
- `APP_DEBUG=false` por padrão. Nenhum segredo real fica nos modelos `*.example`.
- O nome do produto vem de `config/tecnocel.php`; o nome da loja é dado cadastrado no banco.

## Documentação

Prompt e rastreabilidade em `docs/requirements/`, decisões em `docs/DECISIONS.md` e `docs/decisions/TECHNICAL.md`, arquitetura em `docs/ARCHITECTURE.md`, plano em `docs/IMPLEMENTATION_PLAN.md` e `docs/plan/`, estado em `docs/PROJECT_STATUS.md`.

Guia de uso para as lojas em [docs/TRAINING.md](docs/TRAINING.md). Os documentos de operação (servidor, backup e incidentes) ficam fora do repositório público.

## Backup e alertas

~~~powershell
docker compose --profile backup run --rm backup             # backup cifrado com a chave pública do dono (.backup/public.asc)
docker compose run --rm app php artisan security:scan-alerts # o scheduler já roda a cada 5 minutos
~~~

Ensaio completo de restauração: `sh scripts/backup/drill.sh`, no Podman. Ensaio de rollback das migrations: `sh scripts/deploy/rollback-drill.sh`.

## Logomarca (D-36)

Coloque o arquivo em `public/brand/logo.svg` (ou `logo.png`, `logo.webp`, nessa ordem de preferência). Ele aparece na barra, abaixo do nome, com 40 px de altura e fundo transparente; sem o arquivo, nada aparece. O texto alternativo fica em `config/tecnocel.php` (`logo_alt`). O arquivo atual é a versão compacta da logomarca MM System Creator vetorizada (a completa, com nome e lema, é `public/brand/logo-completa.svg`); o LogoTest recusa SVG com script, evento ou endereço externo. Prefira SVG ou PNG com fundo transparente e confira nos dois temas.

## Primeiro administrador de uma loja (D-13)

Depois de criar a loja com `platform:store-create`, o operador cria o primeiro administrador (senha temporária exibida uma única vez; o sistema exige troca de senha e cadastro do TOTP no primeiro acesso):

~~~powershell
docker compose run --rm platform php artisan platform:store-create-admin <id-da-loja> "Nome" email@exemplo.com --operator=<identificador>
~~~

Os demais usuários são criados pelo administrador na tela Usuários (`/usuarios`).

Se o único administrador perder o dispositivo do MFA (D-26), o operador redefine o TOTP dele no servidor (pede confirmação; `--force` dispensa; sem terminal interativo exige `--force`). As sessões do usuário são encerradas e, no próximo acesso, ele cadastra um novo TOTP:

~~~powershell
docker compose run --rm platform php artisan platform:user-reset-mfa <id-da-loja> email@exemplo.com --operator=<identificador>
~~~

## Testes de navegador (lote 1.6a)

Chromium headless com Playwright, em contêineres descartáveis, contra o banco temporário `tecnocel_browser` (os bancos `tecnocel` e `tecnocel_test` não são tocados). Precisa do Docker ligado e do build do frontend (`docker compose exec node sh -c "npm install && npm run build"`). Não fazem parte do `php artisan test`.

~~~powershell
powershell -ExecutionPolicy Bypass -File tests/Browser/run.ps1
~~~

O script cria o banco, aplica as migrations, cria uma loja e um administrador de teste, sobe duas versões da aplicação (1.0.0 e 2.0.0, para simular uma implantação nova), roda os testes e remove tudo ao fim. Cobre telas em 320, 375, 768, 1280 e 1920 px (sem rolagem horizontal, alvos de 44 px), teclado e foco visível, componentes Livewire de usuários e o aviso de nova versão. Qualquer violação da CSP (em bloqueio desde o lote 6.2) reprova o teste. Opções: `-Manter` (não remove o ambiente) e `-Filtro <texto>`. Relatório em `tests/Browser/out/relatorio.json`.

## Sem o Docker Desktop: Podman no WSL (T-14)

Mesmo `compose.yaml`, mesmas imagens e os mesmos testes, com Podman sem root no WSL Ubuntu. Uma vez, com a senha do Ubuntu:

~~~bash
sudo apt-get install -y podman uidmap slirp4netns passt fuse-overlayfs
~~~

O docker-compose oficial, o gitleaks e o Trivy ficam em `~/.local/bin` do WSL. Na raiz do projeto, dentro do WSL:

~~~bash
sh scripts/podman/compose.sh up -d --build --wait                       # pilha completa (app, web, db, worker, scheduler, node)
sh scripts/podman/compose.sh run --rm platform php artisan test         # suíte completa, com a credencial do dono
sh scripts/podman/compose.sh exec node sh -c "npm ci && npm run build"  # build do frontend
sh scripts/podman/browser.sh                                            # testes de navegador
sh scripts/podman/compose.sh down
~~~

Os scripts copiam o projeto para `~/tecnocel-podman` (fora do OneDrive) e rodam lá; o site fica em http://localhost:8080.

Na volta ao Docker Desktop, recrie uma vez o volume do vendor (a imagem do PHP agora roda sem root): `docker volume rm tecnocel_vendor` antes do `docker compose up`.

## Licença

Código público apenas para consulta, com todos os direitos reservados. Veja [LICENSE](LICENSE).
