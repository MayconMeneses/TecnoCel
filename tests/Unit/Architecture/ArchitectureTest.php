<?php

// Arquitetura inicial (AGENTS.md secoes 6 e 7; SEC-001). Novas regras entram junto com os dominios.

arch('o dominio nao depende de Livewire nem da camada HTTP')
    ->expect('App\Domain')
    ->not->toUse(['Livewire', 'App\Livewire', 'App\Http', 'Illuminate\Http']);

arch('nao ha funcoes de depuracao no codigo da aplicacao')
    ->expect(['dd', 'dump', 'ray', 'var_dump', 'print_r'])
    ->not->toBeUsed();

arch('modelos ficam em App\Models ou App\Domain\*\Models')
    ->expect('App\Models')
    ->toBeClasses();

it('nao define Gate::before nem Gate::after que libere tudo', function () {
    $raiz = dirname(__DIR__, 3);
    $proibidos = ['Gate::before', 'Gate::after', '->before(function', 'Gate::define(\'*\''];
    $achados = [];

    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/app', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $arquivo) {
        if ($arquivo->getExtension() !== 'php') {
            continue;
        }
        $conteudo = file_get_contents($arquivo->getPathname());
        foreach ($proibidos as $trecho) {
            if (str_contains($conteudo, $trecho)) {
                $achados[] = $arquivo->getPathname().' contem '.$trecho;
            }
        }
    }

    expect($achados)->toBe([]);
});
