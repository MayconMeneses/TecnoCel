# Funcoes comuns do ambiente Podman (T-14), incluidas por compose.sh e browser.sh. O Podman roda sem root no WSL e
# atende a API do Docker no socket do usuario; o docker-compose oficial le o mesmo compose.yaml do Docker Desktop.
RAIZ="$(cd "$(dirname "$0")/../.." && pwd)"
WORK="$HOME/tecnocel-podman"
export PATH="$HOME/.local/bin:$PATH"
export DOCKER_HOST="unix://${XDG_RUNTIME_DIR:-/run/user/$(id -u)}/podman/podman.sock"
# Configuracao propria e vazia: o ~/.docker do WSL aponta para o guardador de credenciais do Docker Desktop, que nao
# existe aqui. As imagens publicas baixam sem login.
export DOCKER_CONFIG="$HOME/.config/tecnocel/podman-docker"
mkdir -p "$DOCKER_CONFIG"

# Copia o projeto para o disco do Linux (fora do OneDrive, D-18) e entra nele. Os .env ficam so na copia local.
# storage/app/dompdf (cache de fontes do termo de garantia, D-56) e criado pelo usuario do conteiner: o rsync nao
# consegue apaga-lo, falhava e o set -eu parava antes de subir a pilha. Por isso fica fora da sincronizacao.
sincronizar() {
    for f in .env .env.db .env.owner; do
        [ -f "$RAIZ/$f" ] || { echo "Falta $f: rode scripts/setup.sh antes"; exit 1; }
    done
    command -v podman > /dev/null || { echo "Podman ausente: sudo apt-get install -y podman uidmap slirp4netns passt fuse-overlayfs"; exit 1; }
    systemctl --user is-active --quiet podman.socket || systemctl --user enable --now podman.socket
    mkdir -p "$WORK"
    rsync -a --delete --exclude=/.git --exclude=/vendor --exclude=/node_modules --exclude=/storage/logs \
        --exclude=/storage/framework --exclude=/storage/app/dompdf --exclude=/bootstrap/cache --exclude=/tests/Browser/node_modules --exclude=/tests/Browser/out \
        --exclude=/public/build --exclude=/.*/worktrees \
        "$RAIZ/" "$WORK/"
    cd "$WORK"
    sed -i 's/\r$//' .env .env.db .env.owner
    # Servico backup (lote 6.4): so a senha do tecnocel_backup, tirada do .env.db se o .env.backup nao existir.
    [ -f .env.backup ] || sed -n 's/^TECNOCEL_BACKUP_PASSWORD=/PGPASSWORD=/p' .env.db > .env.backup
    sed -i 's/\r$//' .env.backup
    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache tests/Browser/out
    # O PHP roda como www-data no conteiner (sem root): as pastas gravaveis precisam aceitar outro usuario.
    # Arquivos ja criados pelo www-data pertencem a ele e seguem gravaveis; so os do usuario local precisam do chmod.
    find storage bootstrap/cache tests/Browser/out -user "$(id -u)" -exec chmod a+rwX {} + 2> /dev/null || true
}
