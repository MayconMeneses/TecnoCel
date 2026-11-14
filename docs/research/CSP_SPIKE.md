# Spike T-12: CSP estrita com Livewire 4 e Alpine

Data: 2026-11-14. Decisão em avaliação: [T-12](../decisions/TECHNICAL.md). Requisito: SEC-010.
Referências: [SECURITY_BASELINE.md §7](../SECURITY_BASELINE.md), [ARCHITECTURE.md §12](../ARCHITECTURE.md).

## Resultado resumido

| Gate | Estado | Observação |
| --- | --- | --- |
| G1. Leitura da documentação oficial do Livewire 4 e do Alpine | PASS | Fontes e conteúdo abaixo (CONFIRMADO na data). |
| G2. Versões publicadas | PASS | Livewire v4.4.8 (Packagist), `@alpinejs/csp` 3.17.5 (npm). |
| G3. Componente mínimo sob CSP estrita, sem violações (Playwright headless) | **PASS** | 0 violações de CSP com `csp_safe=true`; Livewire e Alpine funcionam (ver "Execução do G3 e G4"). |
| G4. Contraprova: `csp_safe=false` gera violação de `unsafe-eval` | **PASS** | 8 violações `script-src \| eval`; componente quebrado. |
| G5. `style-src` sem `unsafe-inline` | **PASS com ressalva** | Só funciona com nonce no `style-src`; `'self'` puro gera violação (ver abaixo). |

G3 e G4 foram executados em 2026-11-14 (CONFIRMADO, com a saída resumida abaixo). Alcance: Chromium headless (Playwright
1.56.1), um componente mínimo; não cobre `wire:navigate`, upload, Firefox/Safari nem plugins do Alpine.

## O que foi feito

- Docs lidas com `curl.exe` (HTTP 200 nas duas): <https://livewire.laravel.com/docs/4.x/csp> e <https://alpinejs.dev/advanced/csp>.
- Versões: `curl.exe -s https://repo.packagist.org/p2/livewire/livewire.json` (primeira entrada: v4.4.8, requer
  `illuminate/*` ^10 a ^13, PHP ^8.1) e `curl.exe -s https://registry.npmjs.org/@alpinejs/csp/latest` (3.17.5).
- Uma primeira tentativa (Docker desligado) deixou G3/G4 como BLOCKED; com o Docker ligado (server 29.8.2; comandos
  `docker` exigem execução fora do sandbox nesta máquina) o procedimento abaixo foi executado por completo.

## Execução do G3 e G4 (2026-11-14)

Ambiente descartável, fora do projeto, sem montar pastas do host: rede `cspspike`; contêiner `php:8.5-cli` (PHP 8.5.12,
Composer 2.11.2) com projeto de teste em `/tmp/t`: Laravel 13.42.0 + Livewire 4.4.8 (`composer create-project`,
`composer require livewire/livewire:^4.4.8`, `php artisan livewire:publish --config`); contêiner
`mcr.microsoft.com/playwright:v1.56.1-noble` com `playwright@1.56.1` (Chromium headless), na mesma rede.

Montagem: middleware que gera nonce por requisição (`Vite::useCspNonce($nonce)`; o `@livewireScripts`/`@livewireStyles`
do 4.4.8 aplica o nonce sozinho em `<script>` e `<style>`) e emite
`default-src 'self'; script-src 'self' 'nonce-X'; style-src <variante>; base-uri 'self'; form-action 'self'; frame-ancestors 'none'`.
Componente `Counter` (`wire:model.live`, `wire:click="inc"`, `wire:click="add(5)"`, Alpine `x-data/x-text/x-show/x-on:click`).
O script de teste ouve `console`, `pageerror` e `securitypolicyviolation`, digita "Ana", clica nos botões e lê o DOM.

| Cenário | `csp_safe` | `style-src` | Violações CSP | Comportamento |
| --- | --- | --- | --- | --- |
| G3 | true | `'self' 'nonce-X'` | **0** | `wire:model` → "Ana"; `inc` + `add(5)` → n=6; `c++` → "c=1"; `x-show` visível |
| G4 | false | `'self' 'nonce-X'` | **8** (`script-src \| eval`) | n=0 e c="" (nada reage); "Refused to evaluate a string as JavaScript because 'unsafe-eval'…" e "Livewire Expression Error" |
| Estilo | true | `'self'` (sem nonce) | 2 (`style-src-elem \| inline`) | Funcional, mas o `<style>` do Livewire é bloqueado ("Refused to apply inline style") |

Achados adicionais (CONFIRMADO neste teste):

- **Limitação do parser CSP confirmada**: `x-on:click="open = !open; c++"` (duas instruções) falha com
  "CSP Parser Error: Unexpected token: c" (sem violação de CSP, é erro do Alpine); `() => d++` falha com "Unexpected token
  PUNCTUATION ')'". Expressões de uma instrução (`open = !open`, `c++`) funcionam. Regra: um comando por atributo, o resto em método
  PHP ou `Alpine.data`.
- O `livewire.js` servido tem sufixo `-csp` no `id` quando `csp_safe=true`, e o nonce já vai no `<script>` e no `<style data-livewire-style>`.
- Um 419 aparece no console na variante com `report-uri` e POST sem CSRF (rota de teste minha, não do Livewire); irrelevante ao resultado.
- Não testado: `style-src` para atributos `style=""` inline (`style-src-attr`) e Tailwind 4 compilado (nenhum CSS de build no teste).

Limpeza: `docker rm -f cspspike-app cspspike-pw` e `docker network rm cspspike` executados; nenhum volume criado; nada no
projeto. A imagem `mcr.microsoft.com/playwright:v1.56.1-noble` e `php:8.5-cli` ficaram no cache de imagens do Docker.

## Fatos da documentação oficial (CONFIRMADO em 2026-11-14)

1. **Livewire 4 tem build "CSP-safe"**: em `config/livewire.php`, `'csp_safe' => true`. Isso troca também o avaliador do
   Alpine pelo build compatível com CSP (todas as expressões Alpine da aplicação passam a obedecer às limitações abaixo).
2. Cabeçalho de exemplo da documentação:
   `Content-Security-Policy: default-src 'self'; script-src 'nonce-[random]' 'strict-dynamic'; style-src 'self' 'unsafe-inline';`
   Pontos-chave: sem `unsafe-eval`; scripts por nonce; `strict-dynamic` sugerido para scripts carregados dinamicamente.
3. **Funciona** no modo CSP-safe: `wire:click="metodo"`, `wire:click="metodo('a', 25)"`, `wire:click="metodo({ a: 1 })"`,
   `wire:click="$set('user.active', true)"`, `wire:model` e `wire:model.live` (incl. `user.name`), `wire:show="user.role === 'admin'"`;
   no Alpine: `x-data="{ count: 0 }"`, `count++`, `count = 0`, `x-text="'Hello ' + name"`, `x-show="count > 5"`,
   `x-model`, ternário, `&&`, `!`, `items.push('c')`, literais de objeto e array.
4. **Não funciona** (build CSP do Alpine): arrow functions e IIFE; template literals; spread (`{ ...x }`); destructuring;
   atribuição a propriedade aninhada em expressão (`user.name = 'John'`); acesso dinâmico (`obj[chave]`, `this[nome]()`);
   globais (`console`, `document`, `window`, `Math`, `parseInt`, `JSON`); `x-html` e `$el.insertAdjacentHTML` com HTML;
   encadeamentos como `items.filter(i => i.active).length`.
5. Caminho recomendado pela documentação: lógica complexa em `Alpine.data('nome', () => ({...}))` dentro de
   `<script nonce="...">`, ou em método PHP do componente Livewire; no HTML, só nomes de propriedades e chamadas simples.
6. Custo: parser próprio, parsing inicial um pouco mais lento e bundle um pouco maior (irrelevante para o porte do Tecnocel).

### Pontos a observar (resolvidos no G3, exceto os marcados)

- Estilo: `style-src 'self'` puro bloqueia o `<style>` que o Livewire injeta; `style-src 'self' 'nonce-X'` resolve, sem
  `unsafe-inline` (CONFIRMADO). Tailwind 4 compilado e `style="..."` inline: NÃO VERIFICADO.
- Nonce nas tags do Livewire: automático via `Vite::useCspNonce()` na 4.4.8 (CONFIRMADO).
- Plugins do Alpine (mask, focus etc.): NÃO VERIFICADO; usar só o que for provado compatível com o build CSP.

## Procedimento usado (referência para reexecutar; EXECUTADO em 2026-11-14)

Tudo fora do projeto, em rede e contêineres descartáveis, sem montar a pasta do projeto:

~~~powershell
docker network create cspspike
docker run -d --rm --name cspspike-app --network cspspike -w /tmp php:8.5-cli sh -c "sleep infinity"
docker exec cspspike-app sh -c "apt-get update -qq && apt-get install -y -qq git unzip curl >/dev/null && curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer"
docker exec -w /tmp cspspike-app composer create-project laravel/laravel t "^13.0" --no-interaction
docker exec -w /tmp/t cspspike-app sh -c "composer require livewire/livewire:^4.4.8 --no-interaction && php artisan livewire:publish --config"
~~~

Depois, em `/tmp/t` no contêiner:

1. `config/livewire.php`: `'csp_safe' => true`.
2. Middleware que gera um nonce (`base64_encode(random_bytes(16))`), o disponibiliza à view e emite
   `Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-X'; style-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'; report-uri /csp-report`.
   Variante para G4: `csp_safe=false` com o mesmo cabeçalho.
3. Componente `Counter` com `public string $name = ''; public int $n = 0;`, métodos `inc` e `add($v)`; view com
   `<input wire:model.live="name">`, `<button wire:click="inc">`, `<button wire:click="add(5)">`, `<span>{{ $n }}</span>` e um bloco
   Alpine `<div x-data="{ open: false, c: 0 }">` com `x-on:click="open = !open; c++"`, `x-text="'c=' + c"` e `x-show="open"`.
   Incluir um caso proibido (`x-on:click="() => c++"`) para registrar a falha controlada e sua mensagem.
4. `php artisan key:generate` e `php artisan serve --host=0.0.0.0 --port=8000` em segundo plano.
5. Playwright em outro contêiner da mesma rede (`mcr.microsoft.com/playwright`, `npx playwright`): abrir
   `http://cspspike-app:8000`, ouvir `console`, `pageerror` e o evento `securitypolicyviolation`; digitar no input, clicar nos
   botões e conferir que `$n`, `c` e `x-show` mudam. G3 PASS = zero violações e comportamento correto.
   G4 PASS = com `csp_safe=false` aparece violação de `unsafe-eval` (prova que o teste detecta o problema).
6. Limpeza: `docker rm -f cspspike-app` e `docker network rm cspspike`.

## Limitações do build CSP do Alpine que afetam o Tecnocel

- Toda expressão inline deve ser simples (nome, chamada com literais, `++`, comparação, ternário). Regra de equipe: **zero
  lógica em atributo**; usar `Alpine.data` registrado no bundle (servido de `'self'`) ou método PHP.
- Sem `x-html` (reforça a proibição de `{!! !!}` com dado de usuário).
- Componentes de terceiros (máscaras, datepickers) avaliados um a um; máscara de dinheiro segue a regra de `Money`
  (entrada pt-BR por função testada).
- Bibliotecas que usem `eval`/`new Function` (alguns gráficos e editores) ficam fora; relatórios devem usar biblioteca sem isso.
- Teste Playwright dos fluxos críticos que falhe em qualquer `securitypolicyviolation` (Fase 6).

## Recomendação final (G3 e G4 PASS)

1. **Adotar `csp_safe => true`** do Livewire 4 como padrão e escrever as views já dentro das limitações acima. O build padrão
   exige `unsafe-eval`, que o prompt proíbe (§27); não há alternativa que mantenha a baseline.
2. **Script**: `script-src 'self' 'nonce-{random}'`, sem `unsafe-eval` e sem `unsafe-inline`. Usar `'strict-dynamic'` só se o
   G3 mostrar necessidade (em navegadores modernos ele faz `'self'` ser ignorado).
3. **Estilo**: usar `style-src 'self' 'nonce-{random}'` (provado com o Livewire); sem `unsafe-inline`. Se Tailwind ou algum
   atributo `style=""` exigir inline, tratar no teste da Fase 1 e só então abrir exceção pontual, nunca em `script-src`.
4. **Rollout**: `Content-Security-Policy-Report-Only` com `/csp-report` (sem dados pessoais nem query string) desde a Fase 1;
   percorrer login, OS, upload, pagamento, relatório e tela de 375 px; corrigir violações; bloquear só na Fase 6, mantendo
   o Report-Only em paralelo por um tempo (SECURITY_BASELINE §7).
5. Nonce por requisição, nunca reutilizado nem cacheado; respostas em cache não podem fixar o nonce.
6. Se o G3 falhar por motivo estrutural do Livewire 4.4.8, registrar a causa raiz e abrir exceção pontual em DECISIONS.md
   (nonce ou hash e risco), sem afrouxar `script-src` globalmente.

## Revisão de segurança (§20.2)

- Spike leu documentação pública e rodou projeto sintético descartável; nenhum dado real, segredo ou `.env` do Tecnocel; nada instalado no projeto.
- Rede: documentação, Packagist, npm e registries de imagens/pacotes (Docker Hub, mcr.microsoft.com, getcomposer.org).
- Conteúdo de terceiros tratado como dado: `style-src 'unsafe-inline'` e `strict-dynamic` da doc foram listados para teste, não adotados.
- Verificado: documentação, versões, G3, G4 e `style-src` com nonce (Chromium). Não verificado: `wire:navigate`, uploads,
  plugins do Alpine, Tailwind 4 compilado, outros navegadores.
