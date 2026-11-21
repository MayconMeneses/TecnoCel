<?php

namespace Tests\Support;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Enums\ApprovalPart;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Carbon\CarbonImmutable;
use Tests\Support\QuoteFixture as Q;
use Tests\Support\RlsFixture as F;
use Tests\Support\TransitionFixture as X;

/** Cenarios dos testes de relatorio (lote 5.3). Cada metodo cria fora de qualquer F::em aninhado. */
final class ReportFixture
{
    /** Instante local da loja (fuso de Fortaleza) para o travelTo do teste. */
    public static function local(string $dataHora): CarbonImmutable
    {
        return CarbonImmutable::parse($dataHora, 'America/Fortaleza');
    }

    /** OS da loja com um servico de descricao dada, orcamento aprovado e servico concluido agora. */
    public static function concluida(User $admin, string $servico, int $loja = F::LOJA_A, ?ServiceOrder $emDiagnostico = null, string $tipo = 'service'): ServiceOrder
    {
        $os = $emDiagnostico ?? Q::osEmDiagnostico($loja);
        $v = Q::enviar($admin, Q::rascunho($admin, $os, Q::dados([Q::linha($servico, '1', '200,00', $tipo)])));
        $versao = Q::versaoDaOs($v);
        F::em($loja, fn () => app(ApproveQuote::class)->handle($admin, $v->id, QuoteDecisionChannel::InPerson, 'Maria', ApprovalPart::Available, $versao));

        return X::agir($admin, X::recarregar($os), T::CompleteService);
    }

    /** Sufixo aleatorio: descricoes unicas por execucao, porque a suite nao limpa o banco. */
    public static function sufixo(): string
    {
        return bin2hex(random_bytes(5));
    }
}
