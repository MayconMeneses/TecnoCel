<?php

// TM-05 e TM-07 (lote 6.1): nenhuma view imprime HTML sem escape, e so os gateways listados fazem chamada de saida
// (WhatsApp e, desde a fase 3, o Master).

/** @return list<string> caminhos relativos dos arquivos de $pasta cujo conteudo casa com $padrao */
function arquivosQueCasam(string $pasta, string $sufixo, string $padrao): array
{
    $raiz = dirname(__DIR__, 3);
    $achados = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz.'/'.$pasta, FilesystemIterator::SKIP_DOTS)) as $f) {
        if (str_ends_with($f->getFilename(), $sufixo) && preg_match($padrao, (string) file_get_contents($f->getPathname())) === 1) {
            $achados[] = str_replace('\\', '/', substr($f->getPathname(), strlen($raiz) + 1));
        }
    }
    sort($achados);

    return $achados;
}

const SAIDA_HTTP = '/Facades\\\\Http\b|GuzzleHttp|curl_[a-z]+\(|fsockopen\(|stream_socket_client\(|(file_get_contents|fopen)\(\s*[\'"]https?:/';

it('nenhuma view usa {!! !!} (saida sem escape)', function () {
    expect(arquivosQueCasam('resources/views', '.blade.php', '/\{!!/'))->toBe([]);
});

it('so os gateways do WhatsApp e do Master fazem chamada HTTP de saida em todo o app/', function () {
    expect(arquivosQueCasam('app', '.php', SAIDA_HTTP))->toBe(['app/Domain/Licensing/Gateways/MasterApiGateway.php', 'app/Domain/WhatsApp/Gateways/CloudApiGateway.php']);
});

it('o detector de saida reconhece as formas de chamada externa', function () {
    foreach (['use Illuminate\\Support\\Facades\\Http;', 'new GuzzleHttp\\Client', 'curl_exec($c)', "file_get_contents('https://x')", 'fopen("http://y", "r")'] as $codigo) {
        expect(preg_match(SAIDA_HTTP, $codigo))->toBe(1, $codigo);
    }
    expect(preg_match(SAIDA_HTTP, 'file_get_contents($caminho)'))->toBe(0);
});
