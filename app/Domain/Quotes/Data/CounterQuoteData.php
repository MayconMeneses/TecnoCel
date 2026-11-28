<?php

namespace App\Domain\Quotes\Data;

use App\Domain\Quotes\Enums\ApprovalPart;
use Illuminate\Validation\ValidationException;

/**
 * Orcamento lancado no balcao, junto da abertura da OS (D-39): uma linha de mao de obra e uma de peca, cada uma com o
 * valor cobrado do cliente. O valor da peca e opcional (D-66): peca sem valor entra no orcamento como R$ 0,00, ja
 * incluida na mao de obra. Os itens passam pela mesma validacao do editor (QuoteDraftData). O custo da peca para a
 * loja nao entra aqui: fica no livro de custos (lote 3.1).
 */
final readonly class CounterQuoteData
{
    /** Indice de cada linha nos erros de validacao: items.0 = mao de obra, items.1 = peca. */
    public const LINHA_MAO_DE_OBRA = 0;

    public const LINHA_PECA = 1;

    private function __construct(
        public int $technicianId,
        public QuoteDraftData $draft,
        public bool $approvedNow,
        public string $approvedByName,
        public ApprovalPart $part,
    ) {}

    public static function fromInput(
        string $technicianId,
        string $laborDescription,
        string $laborPrice,
        string $partDescription,
        string $partPrice,
        bool $approvedNow,
        string $approvedByName,
        string $partAvailability,
    ): self {
        $erros = [];
        $tecnico = preg_match('/^\d{1,18}$/', trim($technicianId)) === 1 ? (int) $technicianId : 0;
        if ($tecnico < 1) {
            $erros['quote.technicianId'] = 'Escolha o técnico responsável para lançar o orçamento.';
        }
        $temMaoDeObra = trim($laborPrice) !== '';
        $temPeca = trim($partDescription) !== '' || trim($partPrice) !== '';
        // D-66: a peca pode ir sem valor (fica dentro da mao de obra); o orcamento precisa de algum valor.
        if (! $temMaoDeObra && trim($partPrice) === '') {
            $erros['quote.items'] = 'Informe o valor da mão de obra ou o valor da peça.';
        }
        $nome = trim($approvedByName);
        if ($approvedNow && ($nome === '' || mb_strlen($nome) > 120)) {
            $erros['quote.approvedByName'] = 'Informe quem aprovou (até 120 caracteres).';
        }
        $peca = ApprovalPart::tryFrom($partAvailability);
        if ($approvedNow && $peca === null) {
            $erros['quote.partAvailability'] = 'Diga se a peça está disponível ou se vai ser pedida.';
        }
        $usadas = [];
        if ($temMaoDeObra) {
            $usadas[self::LINHA_MAO_DE_OBRA] = ['kind' => 'service', 'description' => trim($laborDescription) === '' ? 'Mão de obra' : $laborDescription, 'quantity' => '1', 'unitPrice' => $laborPrice];
        }
        if ($temPeca) {
            $usadas[self::LINHA_PECA] = ['kind' => 'part', 'description' => $partDescription, 'quantity' => '1', 'unitPrice' => trim($partPrice) === '' ? '0,00' : $partPrice];
        }
        // Cada linha e validada sozinha para o erro voltar com a posicao fixa (items.0 ou items.1) e cair no campo certo.
        foreach ($usadas as $posicao => $linha) {
            try {
                QuoteDraftData::fromInput([$linha], 'none', '', '');
            } catch (ValidationException $e) {
                foreach ($e->errors() as $chave => $mensagens) {
                    $erros[str_replace('items.0.', "items.$posicao.", $chave)] = $mensagens[0];
                }
            }
        }
        if ($erros !== []) {
            throw ValidationException::withMessages($erros);
        }

        return new self($tecnico, QuoteDraftData::fromInput(array_values($usadas), 'none', '', ''), $approvedNow, $nome, $peca ?? ApprovalPart::Available);
    }
}
