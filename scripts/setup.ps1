# Sobe o ambiente do zero: gera .env, .env.db e .env.owner (segredos aleatorios) e executa docker compose up.
# Uso: powershell -File scripts/setup.ps1
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path $PSScriptRoot -Parent)

function New-Secret([int]$bytes = 24) {
    $b = New-Object byte[] $bytes
    [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b)
    return ([Convert]::ToBase64String($b) -replace '[^A-Za-z0-9]', 'x')
}

$secrets = @{
    'CHANGE_ME_APP_DB' = New-Secret
    'CHANGE_ME_SUPER'  = New-Secret
    'CHANGE_ME_OWNER'  = New-Secret
    'CHANGE_ME_BACKUP' = New-Secret
}
$keyBytes = New-Object byte[] 32
[System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($keyBytes)
$secrets['CHANGE_ME_APP_KEY'] = 'base64:' + [Convert]::ToBase64String($keyBytes)

$enc = New-Object System.Text.UTF8Encoding($false)
$alvo = [ordered]@{ '.env.example' = '.env'; '.env.db.example' = '.env.db'; '.env.owner.example' = '.env.owner' }

# Os tres arquivos compartilham as mesmas senhas: so gera se nenhum existir.
if (-not ($alvo.Values | Where-Object { Test-Path $_ })) {
    foreach ($origem in $alvo.Keys) {
        $conteudo = [IO.File]::ReadAllText((Resolve-Path $origem), $enc)
        foreach ($k in $secrets.Keys) { $conteudo = $conteudo.Replace($k, $secrets[$k]) }
        [IO.File]::WriteAllText((Join-Path (Get-Location) $alvo[$origem]), ($conteudo -replace "`r`n", "`n"), $enc)
    }
    Write-Host 'Arquivos .env, .env.db e .env.owner criados com segredos aleatorios.'
} else {
    Write-Host 'Arquivos de ambiente ja existem; mantidos.'
}

# Servico backup (lote 6.4): so a senha do tecnocel_backup, tirada do .env.db (tambem em instalacoes antigas).
if (-not (Test-Path '.env.backup')) {
    $linha = [IO.File]::ReadAllLines((Resolve-Path '.env.db'), $enc) | Where-Object { $_ -like 'TECNOCEL_BACKUP_PASSWORD=*' } | Select-Object -First 1
    [IO.File]::WriteAllText((Join-Path (Get-Location) '.env.backup'), ($linha -replace '^TECNOCEL_BACKUP_PASSWORD=', 'PGPASSWORD=') + "`n", $enc)
    Write-Host 'Arquivo .env.backup criado a partir do .env.db.'
}

# Papel tecnocel_platform (T-20): gera a senha que faltar e garante o papel no banco antes das migrations.
& sh scripts/db/ensure-platform-role.sh
if ($LASTEXITCODE -ne 0) { throw "ensure-platform-role falhou (codigo $LASTEXITCODE); precisa do sh do Git Bash no PATH" }
docker compose up -d --build --wait
if ($LASTEXITCODE -ne 0) { throw "docker compose up falhou (codigo $LASTEXITCODE)" }
Write-Host 'Pronto: http://localhost:8080/up'
