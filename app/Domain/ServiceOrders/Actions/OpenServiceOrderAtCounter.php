<?php

namespace App\Domain\ServiceOrders\Actions;

use App\Domain\Identity\Models\User;
use App\Domain\Printing\Actions\PrintOrderTicket;
use App\Domain\Quotes\Actions\ApproveQuote;
use App\Domain\Quotes\Actions\CreateQuoteDraft;
use App\Domain\Quotes\Actions\SubmitQuote;
use App\Domain\Quotes\Actions\UpdateQuoteDraft;
use App\Domain\Quotes\Data\CounterQuoteData;
use App\Domain\Quotes\Enums\QuoteDecisionChannel;
use App\Domain\Quotes\Models\QuoteVersion;
use App\Domain\ServiceOrders\Data\IntakeData;
use App\Domain\ServiceOrders\Models\ServiceOrder;
use App\Domain\ServiceOrders\UnlockSecretVault;
use Illuminate\Support\Facades\DB;

/**
 * Abertura da OS no balcao com o orcamento junto (D-39). Sem orcamento, e so OpenServiceOrder. Com orcamento, numa
 * transacao so e sempre pelas Actions e pelo motor de transicoes (nada grava status direto): abre a OS, atribui o
 * tecnico, inicia o diagnostico, monta e envia o orcamento e, se o cliente aprovou na hora, registra a aprovacao
 * presencial. Qualquer falha desfaz tudo. A chave de criacao vale para o conjunto: repetir o envio devolve a mesma OS
 * sem um segundo orcamento.
 */
final class OpenServiceOrderAtCounter
{
    public function __construct(
        private readonly OpenServiceOrder $abrir,
        private readonly AssignTechnician $atribuir,
        private readonly StartDiagnosis $diagnostico,
        private readonly CreateQuoteDraft $rascunho,
        private readonly UpdateQuoteDraft $itens,
        private readonly SubmitQuote $enviar,
        private readonly ApproveQuote $aprovar,
        private readonly UnlockSecretVault $cofre,
        private readonly PrintOrderTicket $cupom,
    ) {}

    public function handle(User $ator, int $customerId, IntakeData $dados, string $creationKey, ?CounterQuoteData $orcamento, string $unlockCode = ''): ServiceOrder
    {
        return DB::transaction(function () use ($ator, $customerId, $dados, $creationKey, $orcamento, $unlockCode): ServiceOrder {
            $os = $this->open($ator, $customerId, $dados, $creationKey, $orcamento, $unlockCode)->refresh();
            $this->cupom->onOpening($ator, $os);   // D-114

            return $os;
        });
    }

    private function open(User $ator, int $customerId, IntakeData $dados, string $creationKey, ?CounterQuoteData $orcamento, string $unlockCode): ServiceOrder
    {
        if ($orcamento === null) {
            return DB::transaction(function () use ($ator, $customerId, $dados, $creationKey, $unlockCode): ServiceOrder {
                $os = $this->abrir->handle($ator, $customerId, $dados, $creationKey);
                // D-70: a senha informada pelo cliente vai para o cofre, na mesma transacao da abertura.
                $this->cofre->store($ator, $os, $unlockCode);

                return $os;
            });
        }

        return DB::transaction(function () use ($ator, $customerId, $dados, $creationKey, $orcamento, $unlockCode): ServiceOrder {
            $os = $this->abrir->handle($ator, $customerId, $dados, $creationKey)->refresh();
            $this->cofre->store($ator, $os, $unlockCode);
            if (QuoteVersion::query()->where('service_order_id', $os->id)->exists()) {
                return $os;   // mesmo envio repetido (duplo clique): a OS e o orcamento ja existem
            }
            $os = $this->atribuir->handle($ator, $os->id, $orcamento->technicianId, $os->version, self::chave($creationKey, 'tecnico'));
            $os = $this->diagnostico->handle($ator, $os->id, $os->version, self::chave($creationKey, 'diagnostico'));
            $versao = $this->rascunho->handle($ator, $os->id);
            $this->itens->handle($ator, $versao->id, $orcamento->draft);
            $this->enviar->handle($ator, $versao->id, $os->refresh()->version, self::chave($creationKey, 'envio'));
            if ($orcamento->approvedNow) {
                $os->refresh();
                $this->aprovar->handle($ator, $versao->id, QuoteDecisionChannel::InPerson, $orcamento->approvedByName, $orcamento->part, $os->version, self::chave($creationKey, 'aprovacao'));
            }

            return $os->refresh();
        });
    }

    /** Chave de cada passo derivada da chave de criacao (o motor exige 16 a 64 letras e numeros, uma por acao). */
    private static function chave(string $creationKey, string $passo): string
    {
        return substr(hash('sha256', $creationKey.'|'.$passo), 0, 40);
    }
}
