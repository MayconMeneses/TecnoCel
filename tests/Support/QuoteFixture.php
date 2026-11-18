<?php

namespace Tests\Support;

use App\Domain\Identity\Models\User;
use App\Domain\Quotes\Actions\CreateQuoteDraft;
use App\Domain\Quotes\Actions\ReviseQuote;
use App\Domain\Quotes\Actions\SubmitQuote;
use App\Domain\Quotes\Actions\UpdateQuoteDraft;
use App\Domain\Quotes\Data\QuoteDraftData;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Enums\ServiceOrderTransition as T;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use Closure;

/** Apoio dos testes de orcamento: OS em diagnostico, rascunhos com itens e os atalhos de enviar e revisar. */
final class QuoteFixture
{
    /** OS da loja ja em em_diagnostico (tecnico atribuido). */
    public static function osEmDiagnostico(int $loja = RlsFixture::LOJA_A): ServiceOrder
    {
        $tec = TransitionFixture::tecnico($loja);

        return TransitionFixture::agir($tec, TransitionFixture::os($loja, $tec), T::StartDiagnosis);
    }

    /** @return array{kind: string, description: string, quantity: string, unitPrice: string} */
    public static function linha(string $descricao = 'Troca de tela', string $quantidade = '1', string $preco = '400,00', string $tipo = 'service'): array
    {
        return ['kind' => $tipo, 'description' => $descricao, 'quantity' => $quantidade, 'unitPrice' => $preco];
    }

    /** Servicos 400,00 + pecas 150,00 = subtotal 550,00 (EX-05) por padrao. */
    /** @param  list<array{kind: string, description: string, quantity: string, unitPrice: string}>|null  $linhas */
    public static function dados(?array $linhas = null, string $modo = 'none', string $valor = '', string $obs = ''): QuoteDraftData
    {
        $linhas ??= [self::linha(), self::linha('Bateria', '1', '150,00', 'part')];

        return QuoteDraftData::fromInput($linhas, $modo, $valor, $obs);
    }

    public static function rascunho(User $ator, ServiceOrder $os, ?QuoteDraftData $dados = null): QuoteVersion
    {
        return RlsFixture::em($os->store_id, function () use ($ator, $os, $dados): QuoteVersion {
            $v = app(CreateQuoteDraft::class)->handle($ator, $os->id);

            return app(UpdateQuoteDraft::class)->handle($ator, $v->id, $dados ?? self::dados());
        });
    }

    public static function enviar(User $ator, QuoteVersion $v, ?string $chave = null): QuoteVersion
    {
        $versaoOs = self::versaoDaOs($v);

        return RlsFixture::em($v->store_id, fn () => app(SubmitQuote::class)->handle($ator, $v->id, $versaoOs, $chave));
    }

    public static function revisar(User $ator, QuoteVersion $v, ?string $chave = null): QuoteVersion
    {
        $versaoOs = self::versaoDaOs($v);

        return RlsFixture::em($v->store_id, fn () => app(ReviseQuote::class)->handle($ator, $v->id, $versaoOs, $chave));
    }

    public static function recarregar(QuoteVersion $v): QuoteVersion
    {
        return RlsFixture::em($v->store_id, fn () => QuoteVersion::query()->findOrFail($v->id));
    }

    /**
     * Fecha uma chamada na loja A para uso em toThrow (a execucao so ocorre quando o teste chamar).
     *
     * @param  Closure(): mixed  $acao
     * @return Closure(): mixed
     */
    public static function naLojaA(Closure $acao): Closure
    {
        return fn (): mixed => RlsFixture::em(RlsFixture::LOJA_A, $acao);
    }

    /** Versao (otimista) atual da OS da versao de orcamento. */
    public static function versaoDaOs(QuoteVersion $v): int
    {
        return RlsFixture::em($v->store_id, fn () => ServiceOrder::query()->findOrFail($v->service_order_id)->version);
    }
}
