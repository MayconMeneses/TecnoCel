<?php

// SEC-005: SQL cru e withoutGlobalScopes so em classes autorizadas; set_config so no contexto local da transacao.

/** @return list<string> Prefixos autorizados (relativos a raiz). Reports usa store_id explicito (AGENTS.md secao 7). */
function prefixosAutorizadosParaSqlCru(): array
{
    return ['app/Support/Tenancy/', 'app/Domain/Reports/'];
}

/** @return array<string, string> caminho relativo => conteudo */
function fontesDaAplicacao(): array
{
    $raiz = dirname(__DIR__, 3);
    $fontes = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/app', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $arquivo) {
        if ($arquivo->getExtension() === 'php') {
            $fontes[str_replace('\\', '/', substr($arquivo->getPathname(), strlen($raiz) + 1))] = (string) file_get_contents($arquivo->getPathname());
        }
    }

    return $fontes;
}

it('SQL cru e withoutGlobalScopes ficam so em classes autorizadas', function () {
    $padrao = '/DB::(raw|select|selectOne|statement|unprepared|insert|update|delete)\s*\(|->(selectRaw|whereRaw|orderByRaw|havingRaw|groupByRaw|fromRaw|joinRaw)\s*\(|withoutGlobalScopes?\s*\(|DB::connection\([^)]*\)->(select|statement|unprepared)/';
    $achados = [];
    foreach (fontesDaAplicacao() as $caminho => $conteudo) {
        $autorizado = array_filter(prefixosAutorizadosParaSqlCru(), fn ($p) => str_starts_with($caminho, $p)) !== [];
        if (! $autorizado && preg_match($padrao, $conteudo) === 1) {
            $achados[] = $caminho;
        }
    }

    expect($achados)->toBe([]);
});

it('set_config so aparece com is_local verdadeiro, dentro de app/Support/Tenancy', function () {
    $achados = [];
    foreach (fontesDaAplicacao() as $caminho => $conteudo) {
        if (! str_contains($conteudo, 'set_config')) {
            continue;
        }
        $local = str_starts_with($caminho, 'app/Support/Tenancy/');
        $sessao = preg_match('/set_config\([^)]*,\s*false\s*\)/i', $conteudo) === 1;
        if (! $local || $sessao) {
            $achados[] = $caminho;
        }
    }

    expect($achados)->toBe([]);
});

it('modelos de loja em App Domain usam BelongsToStore quando tem store_id (regra ativa a partir dos dominios)', function () {
    $sem = [];
    foreach (fontesDaAplicacao() as $caminho => $conteudo) {
        if (preg_match('#^app/Domain/[^/]+/Models/#', $caminho) === 1
            && str_contains($conteudo, 'store_id')
            && ! str_contains($conteudo, 'BelongsToStore')
            && ! str_contains($conteudo, 'class Store ')) {
            $sem[] = $caminho;
        }
    }

    expect($sem)->toBe([]);
});
