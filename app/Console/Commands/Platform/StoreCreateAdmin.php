<?php

namespace App\Console\Commands\Platform;

use App\Domain\Identity\Actions\CreateStoreAdmin;
use App\Domain\Identity\Data\AdminInput;
use App\Domain\Stores\Data\PlatformInput;

final class StoreCreateAdmin extends PlatformCommand
{
    protected $signature = 'platform:store-create-admin {store : Id da loja} {name : Nome do administrador} {email : E-mail de login} {--operator= : Quem executa (obrigatorio, vai para o evento de auditoria)}';

    protected $description = 'Cria o primeiro administrador de uma loja (D-13), com senha temporaria exibida uma unica vez.';

    public function handle(CreateStoreAdmin $action): int
    {
        return $this->guarded(function () use ($action): int {
            $loja = PlatformInput::storeId($this->argument('store'));
            $nome = AdminInput::name((string) $this->argument('name'));
            $email = AdminInput::email((string) $this->argument('email'));
            $operador = PlatformInput::operator($this->option('operator'));
            $senha = $action->handle($loja, $nome, $email, $operador);
            $this->info("Administrador criado na loja {$loja}. Verificação em duas etapas e troca de senha são exigidas no primeiro acesso.");
            $this->line('Senha temporária (aparece só agora; entregue por canal seguro): '.$senha);

            return self::SUCCESS;
        });
    }
}
