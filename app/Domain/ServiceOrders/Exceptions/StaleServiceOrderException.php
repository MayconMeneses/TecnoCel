<?php

namespace App\Domain\ServiceOrders\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** 409: a tela mostrava uma versao antiga da OS (outra pessoa mudou antes). Mensagem amigavel, sem detalhe interno. */
final class StaleServiceOrderException extends HttpException
{
    public function __construct()
    {
        parent::__construct(409, 'Esta ordem de serviço foi alterada por outra pessoa. Recarregue a página e confira o estado atual antes de tentar de novo.');
    }
}
