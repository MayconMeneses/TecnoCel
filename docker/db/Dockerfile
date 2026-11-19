# Banco de desenvolvimento (T-03): a imagem oficial do PostgreSQL 18 com as atualizacoes de seguranca do Debian ja
# publicadas e ainda nao incluidas nela (Trivy, lote 6.2: zlib1g). Mesma versao e mesma base: o volume pgdata segue valido.
FROM postgres:18

RUN apt-get update \
    && apt-get upgrade -y --no-install-recommends \
    && rm -rf /var/lib/apt/lists/*
