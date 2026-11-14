<?php

use App\Domain\Audit\Enums\SecurityEventSeverity;
use App\Support\Security\SecurityLog;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;

// SECURITY_BASELINE secao 8: canal de log de seguranca em JSON, separado do operacional, sem dado pessoal nem segredo.
function logTemporario(): string
{
    $dir = sys_get_temp_dir().'/tecnocel-seclog-'.bin2hex(random_bytes(4));
    mkdir($dir);
    config(['logging.channels.security.path' => $dir.'/security.log']);
    Log::forgetChannel('security');

    return $dir;
}

it('o canal security escreve uma linha JSON por evento, em arquivo proprio', function () {
    $dir = logTemporario();
    SecurityLog::write(SecurityEventSeverity::Warning, 'store_suspended', ['store_id' => 7, 'operator' => 'maycon']);

    $arquivos = glob($dir.'/security*.log');
    expect($arquivos)->toHaveCount(1);
    $linha = json_decode(trim((string) file_get_contents($arquivos[0])), true, 512, JSON_THROW_ON_ERROR);
    expect($linha['message'])->toBe('store_suspended')
        ->and($linha['level_name'])->toBe('WARNING')
        ->and($linha['context'])->toBe(['store_id' => 7, 'operator' => 'maycon'])
        ->and(array_key_exists('datetime', $linha))->toBeTrue();
});

it('segredo e dado pessoal no contexto sao recusados antes de chegar ao log', function () {
    $dir = logTemporario();
    $ruins = [['password' => 'x'], ['api_token' => 'x'], ['email' => 'a@b.com'], ['telefone' => '1'], ['nota' => 'ligar 11 98765-4321'], ['nota' => 'fulano@exemplo.com'], ['dados' => ['a']]];
    foreach ($ruins as $ctx) {
        expect(fn () => SecurityLog::write(SecurityEventSeverity::Info, 'x', $ctx))->toThrow(InvalidArgumentException::class);
    }
    expect(glob($dir.'/security*.log'))->toBe([]);
});

it('o canal security e distinto do canal padrao e usa formatador JSON', function () {
    expect(config('logging.channels.security.formatter'))->toBe(JsonFormatter::class)
        ->and(config('logging.channels.security.path'))->not->toBe(config('logging.channels.single.path'));
});
