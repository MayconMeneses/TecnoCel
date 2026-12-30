<?php

namespace App\Domain\Printing;

use App\Domain\Finance\Enums\PaymentMethod;
use App\Domain\Finance\Models\StoreCheckout;
use App\Domain\Printing\EscPos\Ticket;
use App\Domain\Printing\Models\PrintDevice;
use App\Domain\ServiceOrders\DeliverySlot;

/** Cupons que nao sao nota: o comprovante da opcao B, sempre com o aviso de que nao substitui a nota, e a folha de teste. */
final class PlainTickets
{
    public const AVISO = 'COMPROVANTE NÃO FISCAL. NÃO SUBSTITUI DOCUMENTO FISCAL.';

    public static function receipt(StoreCheckout $f, Ticket $t): string
    {
        StoreHeader::put($t, $f->store_id)->center()->bold('COMPROVANTE DE VENDA')->left()
            ->line($f->created_at->copy()->setTimezone(DeliverySlot::FUSO)->format('d/m/Y H:i'))->rule();
        foreach ($f->sales()->orderBy('id')->get() as $v) {
            $t->line($v->description)->pair('  '.$v->quantity.' x '.$v->unit_price->format(), $v->amount->add($v->discount_amount)->format());
        }

        $t->rule();
        if ($f->discount_amount->isPositive()) {
            $t->pair('Valor', $f->total->add($f->discount_amount)->format())->pair('Desconto', '-'.$f->discount_amount->format());
        }
        $t->bold('TOTAL', $f->total->format());
        $pago = $f->total->subtract($f->credit_amount);
        if ($f->method !== null && $pago->isPositive()) {
            $recebido = $f->method === PaymentMethod::Cash && $f->cash_tendered !== null && $f->cash_tendered->greaterThan($pago) ? $f->cash_tendered : $pago;
            $t->pair($f->method->label(), $recebido->format());
            if ($recebido->greaterThan($pago)) {
                $t->pair('Troco', $recebido->subtract($pago)->format());
            }
        }
        if ($f->credit_amount->isPositive()) {
            $t->pair('Fiado', $f->credit_amount->format());
        }

        return $t->rule()->center()->bold(self::AVISO)->finish();
    }

    public static function test(PrintDevice $d, Ticket $t): string
    {
        return $t->center()->bold('TESTE DE IMPRESSORA')->line('SEM VALOR FISCAL')->line($d->name)->left()
            ->line('12345678901234567890123456789012')->line('A régua acima cabe numa linha.')->line('ação, você, três, café, avó, pôr')
            ->center()->line('Leia o QR com o celular:')->qr('https://example.com/tecnocel-teste-de-impressao')->line('Se leu, está pronta.')->finish();
    }
}
