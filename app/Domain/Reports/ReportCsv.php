<?php

namespace App\Domain\Reports;

use App\Support\Money\Money;

/**
 * CSV do relatorio (D-29, R-6): separador ";" e decimal com virgula (planilha em pt-BR), UTF-8 com BOM. Texto que
 * comeca com =, +, -, @, tabulacao ou retorno ganha um apostrofo na frente, para a planilha nunca executar como formula
 * (descricao de servico e texto livre do orcamento). Numeros saem do Money em centavos, sem float.
 */
final class ReportCsv
{
    public static function render(PeriodChoice $escolha, StoreReport $r): string
    {
        $linhas = [['Seção', 'Indicador', 'Valor'], ['Período', self::texto($escolha->label()), $escolha->firstDay.' a '.$escolha->lastDay]];
        $contagens = [
            'Aparelhos recebidos (OS abertas no período)' => $r->counts['received'],
            'Dos recebidos, retornos em garantia' => $r->counts['received_returns'],
            'Aparelhos entregues' => $r->counts['delivered'],
            'Dos entregues, sem conserto' => $r->counts['delivered_not_repaired'],
            'OS concluídas (primeira conclusão)' => $r->counts['completed'],
            'OS finalizadas sem conserto' => $r->counts['finished_not_repaired'],
            'OS canceladas' => $r->counts['cancelled'],
            'Clientes atendidos' => $r->customers,
            'OS em andamento no fim do período' => $r->position['in_progress'],
            'Paradas aguardando aprovação' => $r->position['awaiting_approval'],
            'Paradas aguardando peça' => $r->position['awaiting_part'],
            'Retornos em garantia abertos' => $r->returns['total'],
            'Retornos cobertos' => $r->returns['covered'],
            'Retornos não cobertos' => $r->returns['not_covered'],
            'Retornos aguardando decisão' => $r->returns['pending'],
        ];
        foreach ($contagens as $nome => $n) {
            $linhas[] = ['Ordens de serviço', $nome, (string) $n];
        }
        $valores = [
            'Faturamento (recebido menos estornos)' => $r->result->revenue,
            'Custos diretos' => $r->result->directCost,
            'Custos de garantia' => $r->result->warrantyCost,
            'Resultado bruto' => $r->result->grossResult,
            'Recebido em dinheiro' => $r->receipts['cash'],
            'Recebido por Pix' => $r->receipts['pix'],
            'Recebido no cartão de débito' => $r->receipts['debit_card'],
            'Recebido no cartão de crédito' => $r->receipts['credit_card'],
            'Estornos' => $r->receipts['refunds'],
            'Acréscimo do cartão pago pelos clientes (fora do faturamento)' => $r->card['surcharge'],
            'Taxa estimada das maquininhas' => $r->card['fee'],
            'A receber no fim do período (fora do faturamento)' => $r->receivable,
            'Cobrado no período (fora do faturamento)' => $r->charged,
            // D-42: vendas avulsas e despesas; o faturamento acima segue sendo so o das OS (D-04).
            'Vendas no balcão (peças, acessórios e aparelhos)' => $r->operations->sales,
            'Recebido de fiado' => $r->operations->creditReceived,
            'Fiado de vendas em aberto no fim do período (fora do faturamento)' => $r->creditOpen,
            'Descontos dados nas vendas (já fora do valor vendido)' => $r->discounts['total'],
            'Custo das vendas' => $r->operations->salesCost,
            'Despesas da loja' => $r->operations->expenses,
            'Receita total (faturamento mais vendas)' => $r->operations->totalRevenue,
            'Lucro líquido' => $r->operations->netResult,
        ];
        foreach ($valores as $nome => $m) {
            $linhas[] = ['Financeiro (R$)', $nome, self::dinheiro($m)];
        }
        foreach ($r->services as $s) {
            // D-48: o tipo vai na secao; a descricao continua no inicio da celula (a neutralizacao de formula vale nela).
            $linhas[] = [$s['kind'] === 'part' ? 'Peças usadas (itens)' : 'Serviços realizados (itens)', self::texto($s['service']), (string) $s['items']];
        }

        return "\u{FEFF}".implode("\r\n", array_map(fn (array $l) => implode(';', array_map(self::celula(...), $l)), $linhas))."\r\n";
    }

    public static function filename(PeriodChoice $escolha): string
    {
        return match ($escolha->kind) {
            'mes' => 'relatorio-'.$escolha->period->start->format('Y-m').'.csv',
            'ano' => 'relatorio-'.$escolha->period->start->format('Y').'.csv',
            default => 'relatorio-'.$escolha->firstDay.'-a-'.$escolha->lastDay.'.csv',
        };
    }

    /** Texto vindo de fora do codigo: neutraliza inicio de formula de planilha. */
    public static function texto(string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', $v) === 1 ? "'".$v : $v;
    }

    private static function dinheiro(Money $m): string
    {
        return str_replace('.', ',', $m->toDecimalString());
    }

    private static function celula(string $v): string
    {
        return preg_match('/[;"\r\n]/', $v) === 1 ? '"'.str_replace('"', '""', $v).'"' : $v;
    }
}
