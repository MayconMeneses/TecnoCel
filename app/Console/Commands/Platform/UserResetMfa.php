<?php

namespace App\Console\Commands\Platform;

use App\Domain\Identity\Actions\ResetUserMfaByOperator;
use App\Domain\Identity\Data\AdminInput;
use App\Domain\Stores\Data\PlatformInput;

final class UserResetMfa extends PlatformCommand
{
    protected $signature = 'platform:user-reset-mfa {store : Id da loja} {email : E-mail de login do usuario} {--operator= : Quem executa (obrigatorio, vai para o evento de auditoria)} {--force : Dispensa a pergunta de confirmacao}';

    protected $description = 'Redefine o MFA (TOTP) de um usuario da loja que perdeu o dispositivo (D-26). Acao com confirmacao.';

    public function handle(ResetUserMfaByOperator $action): int
    {
        return $this->guarded(function () use ($action): int {
            $loja = PlatformInput::storeId($this->argument('store'));
            $email = AdminInput::email((string) $this->argument('email'));
            $operador = PlatformInput::operator($this->option('operator'));
            if (! $this->option('force')) {
                if (! $this->input->isInteractive()) {
                    $this->error('Sem terminal interativo: confirme com --force para executar.');

                    return self::INVALID;
                }
                if (! $this->confirm("Redefinir o MFA do usuário indicado na loja {$loja}? As sessões dele serão encerradas e ele cadastrará um novo TOTP no próximo acesso.", false)) {
                    $this->warn('Cancelado; nada foi alterado.');

                    return self::FAILURE;
                }
            }
            $action->handle($loja, $email, $operador);
            $this->info("MFA redefinido na loja {$loja}. As sessões do usuário foram encerradas; no próximo acesso ele cadastra um novo TOTP.");

            return self::SUCCESS;
        });
    }
}
