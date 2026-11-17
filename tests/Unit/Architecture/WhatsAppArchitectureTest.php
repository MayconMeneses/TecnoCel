<?php

// SEC-M02 / D-09: o dominio WhatsApp nao usa funcoes de log com token e so o CloudApiGateway fala HTTP.
it('so o CloudApiGateway usa o cliente HTTP no dominio WhatsApp', function () {
    $raiz = dirname(__DIR__, 3).'/app/Domain/WhatsApp';
    $achados = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() === 'php' && str_contains((string) file_get_contents($f->getPathname()), 'Facades\Http') && $f->getFilename() !== 'CloudApiGateway.php') {
            $achados[] = $f->getFilename();
        }
    }

    expect($achados)->toBe([]);
});

it('o codigo do dominio WhatsApp nao registra log', function () {
    $raiz = dirname(__DIR__, 3).'/app/Domain/WhatsApp';
    $achados = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->getExtension() === 'php' && preg_match('/Log::|logger\(|error_log\(/', (string) file_get_contents($f->getPathname())) === 1) {
            $achados[] = $f->getFilename();
        }
    }

    expect($achados)->toBe([]);
});
