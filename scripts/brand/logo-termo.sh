#!/bin/sh
# D-62: gera resources/brand/logo-termo.jpg (logo do sistema no termo de garantia quando a loja nao enviou a dela):
# public/brand/logo.svg desenhada no Chromium do Playwright, com as letras brancas em cinza-escuro, e tratada pelo
# mesmo UpdateStoreLogo::prepare do envio de logotipo. Uso (Podman, T-14): sh scripts/brand/logo-termo.sh
set -eu
P="$(cd "$(dirname "$0")/../.." && pwd)"; S="$P/scripts/brand"
cd "$P"
sh scripts/podman/compose.sh up -d --wait >/dev/null 2>&1 || echo "falha ao subir"
export DOCKER_HOST="unix:///run/user/$(id -u)/podman/podman.sock" DOCKER_CONFIG="$HOME/.config/tecnocel/podman-docker" PATH="$HOME/.local/bin:$PATH"
W="$HOME/tecnocel-podman"
cd "$W"
mkdir -p tests/Browser/out
cp public/brand/logo.svg tests/Browser/out/logo.svg
cp "$S/rasterizar.mjs" tests/Browser/out/rasterizar.mjs
podman run --rm -v "$W/tests/Browser:/work" -v tecnocel_browser_node_modules:/work/node_modules -w /work mcr.microsoft.com/playwright:v1.65.1-noble sh -c "npm install --no-audit --no-fund --silent && node out/rasterizar.mjs"
cp tests/Browser/out/logo-sistema.png storage/app/logo-sistema.png
chmod a+rw storage/app/logo-sistema.png
docker-compose exec -T app php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$bytes = app(App\Domain\Settings\Actions\UpdateStoreLogo::class)->prepare(storage_path("app/logo-sistema.png"));
file_put_contents(storage_path("app/logo-termo.jpg"), $bytes);
$i = getimagesizefromstring($bytes);
echo "jpeg ", $i[0], "x", $i[1], " ", strlen($bytes), " bytes\n";
'
cat storage/app/logo-termo.jpg > "$P/resources/brand/logo-termo.jpg"
rm -f tests/Browser/out/logo.svg tests/Browser/out/rasterizar.mjs tests/Browser/out/logo-sistema.png storage/app/logo-sistema.png storage/app/logo-termo.jpg
echo feito
