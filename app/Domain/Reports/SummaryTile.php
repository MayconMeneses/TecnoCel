<?php

namespace App\Domain\Reports;

/** Quadros do "Resumo do mes" do painel que abrem a lista que forma o numero (D-119). O valor do enum vai no endereco. */
enum SummaryTile: string
{
    case Received = 'recebidos';
    case Completed = 'concluidos';
    case Delivered = 'entregues';
    case Revenue = 'faturamento';
    case Sales = 'vendas';
    case CreditReceived = 'fiado';
    case TotalRevenue = 'receita';
    case Receivable = 'a-receber';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Aparelhos recebidos',
            self::Completed => 'Consertos concluídos',
            self::Delivered => 'Aparelhos entregues',
            self::Revenue => 'Faturamento (recebido)',
            self::Sales => 'Vendas no balcão (pago na hora)',
            self::CreditReceived => 'Recebido de fiado',
            self::TotalRevenue => 'Receita total (OS e vendas)',
            self::Receivable => 'A receber no fim do mês',
        };
    }

    public function explanation(): string
    {
        return match ($this) {
            self::Received => 'Ordens de serviço abertas no mês.',
            self::Completed => 'Ordens com o conserto concluído pela primeira vez no mês.',
            self::Delivered => 'Ordens entregues ao cliente no mês.',
            self::Revenue => 'Pagamentos das ordens de serviço no mês, menos os estornos.',
            self::Sales => 'O que foi pago na hora em cada venda. A parte fiada só entra quando for recebida.',
            self::CreditReceived => 'Pagamentos de fiado recebidos no mês, menos os estornos.',
            self::TotalRevenue => 'Pagamentos das ordens, vendas pagas na hora e fiado recebido no mês.',
            self::Receivable => 'Ordens entregues que ainda não foram pagas por inteiro. O fiado das vendas fica na tela Fiado.',
        };
    }

    /** Quadro de quantidade de ordens (sem dinheiro). */
    public function isCount(): bool
    {
        return in_array($this, [self::Received, self::Completed, self::Delivered], true);
    }
}
