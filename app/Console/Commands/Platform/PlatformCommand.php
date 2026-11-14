<?php

namespace App\Console\Commands\Platform;

use App\Domain\Stores\StoreNotFoundException;
use Closure;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

/**
 * Base dos comandos de plataforma (D-13): so entrada validada, nenhuma saida com segredo e nenhum detalhe de
 * excecao do banco (a mensagem pode trazer host e usuario). Quem executa informa --operator (gravado no evento).
 */
abstract class PlatformCommand extends Command
{
    /** Executa o corpo e traduz as falhas conhecidas em codigo de saida e mensagem generica. */
    protected function guarded(Closure $body): int
    {
        try {
            return $body();
        } catch (InvalidArgumentException|StoreNotFoundException $e) {
            $this->error($e->getMessage());

            return self::INVALID;
        } catch (Throwable) {
            $this->error('Falha ao acessar o banco com a conexao do dono. Rode este comando no servico "platform" do compose (docker compose run --rm platform php artisan ...).');

            return self::FAILURE;
        }
    }
}
