# Testes de navegador (Chromium headless + Playwright) contra um ambiente descartavel com o banco tecnocel_browser.
# Uso (na raiz do projeto, com o Docker Desktop ligado e o build do frontend feito):
#   powershell -ExecutionPolicy Bypass -File tests/Browser/run.ps1
# Nao toca nos bancos tecnocel nem tecnocel_test. Ao fim, remove os contêineres, o volume e o banco temporarios.
#   -Manter       nao remove o ambiente ao fim (para investigar falhas; a proxima execucao sem -Manter recria e limpa tudo)
#   -Filtro <txt> roda so os testes cujo arquivo ou titulo casa com o texto (argumento do "playwright test")
param([switch]$Manter, [string]$Filtro = '')
$ErrorActionPreference = 'Stop'
Set-Location (Resolve-Path (Join-Path $PSScriptRoot '../..'))
$dc = @('compose', '-f', 'compose.yaml', '-f', 'tests/Browser/compose.yaml')
$operador = '--operator=teste-navegador'
$senhaProvisoria = $null

function Invoke-Docker { & docker @args; if ($LASTEXITCODE -ne 0) { throw "docker $($args -join ' ') falhou ($LASTEXITCODE)" } }

# Scripts de shell vao pelo stdin do contêiner Linux: precisam de fim de linha LF.
function Get-Script($caminho) { (Get-Content -Raw $caminho).Replace("`r`n", "`n") }

try {
    Get-Script tests/Browser/db-create.sh | & docker @dc exec -T db sh -s
    if ($LASTEXITCODE -ne 0) { throw 'criacao do banco falhou' }
    Invoke-Docker @dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser --entrypoint sh migrate -c 'php artisan migrate --database=pgsql_owner --force'
    $saida = & docker @dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create 'Loja Navegador' $operador
    if (($saida -join "`n") -notmatch 'id (\d+)') { throw "nao achei o id da loja: $saida" }
    $loja = $Matches[1]
    $saida = & docker @dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create-admin $loja 'Admin Navegador' 'admin@navegador.test' $operador
    if (($saida -join "`n") -notmatch 'agora; entregue por canal seguro\): (\S+)') { throw 'nao achei a senha provisoria' }
    $senhaProvisoria = $Matches[1]
    # Fase 5 (D-86): uma loja em atraso e uma bloqueada, cada uma com o seu administrador (mensalidade.spec.js).
    $senhasCobranca = @{}
    foreach ($situacao in @('atraso', 'bloqueada')) {
        $saida = & docker @dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create "Loja $situacao" $operador
        if (($saida -join "`n") -notmatch 'id (\d+)') { throw "nao achei o id da loja $situacao" }
        $l = $Matches[1]
        $saida = & docker @dc run --rm --no-deps -e DB_DATABASE=tecnocel_browser platform php artisan platform:store-create-admin $l "Admin $situacao" "admin@$situacao.test" $operador
        if (($saida -join "`n") -notmatch 'agora; entregue por canal seguro\): (\S+)') { throw "nao achei a senha de $situacao" }
        $senhasCobranca[$situacao] = $Matches[1]
        Get-Script tests/Browser/billing-seed.sh | & docker @dc exec -T -e "LOJA=$l" -e "SITUACAO=$situacao" db sh -s
        if ($LASTEXITCODE -ne 0) { throw "semente da mensalidade ($situacao) falhou" }
    }
    Invoke-Docker @dc up -d --wait web-browser
    $comando = 'npm install --no-audit --no-fund --silent && npx playwright test ' + $Filtro
    Invoke-Docker @dc run --rm -e ADMIN_EMAIL=admin@navegador.test -e "ADMIN_TEMP_PASSWORD=$senhaProvisoria" -e "ATRASO_TEMP_PASSWORD=$($senhasCobranca['atraso'])" -e "BLOQUEADA_TEMP_PASSWORD=$($senhasCobranca['bloqueada'])" playwright sh -c $comando
}
finally {
    $ErrorActionPreference = 'Continue'
    if (-not $Manter) {
        # Remove so os servicos do profile "browser" (nunca db, app nem volumes do projeto) e o volume do npm do Playwright.
        & docker @dc rm -sf app-browser app-browser-v2 web-browser playwright 2>$null
        & docker volume rm tecnocel_browser_node_modules 2>$null
        Get-Script tests/Browser/db-drop.sh | & docker @dc exec -T db sh -s
    }
}
