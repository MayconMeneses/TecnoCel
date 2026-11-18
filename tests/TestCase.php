<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Fecha as conexoes de banco ao fim de cada teste. Sem RefreshDatabase, o Laravel nao desconecta: a conexao do
     * teste anterior so caia quando o coletor de lixo do PHP liberava a aplicacao, e a suite chegava a esgotar o
     * max_connections do PostgreSQL ("remaining connection slots are reserved"). Registrado no setUp, roda depois
     * das demais rotinas de encerramento do teste.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->beforeApplicationDestroyed(function (): void {
            $db = $this->app->make('db');
            foreach (array_keys($db->getConnections()) as $nome) {
                $db->disconnect($nome);
            }
        });
    }
}
