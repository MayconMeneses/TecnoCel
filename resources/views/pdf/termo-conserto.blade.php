@php
    $loja = $store?->trade_name ?: 'Loja';
    $aparelho = trim(($order->device_type?->label() ?? 'Celular').' '.$order->device_brand.' '.$order->device_model.($order->device_storage ? ' '.$order->device_storage : ''));
    $data = fn ($d) => $d?->format('d/m/Y') ?? 'não registrada';
    $fim = $term->contractualEndsOn ?? $term->legalEndsOn;
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Termo de garantia do conserto</title>
<style>
@include('pdf.partials.estilo')
    .grade td { width: 33%; }
    .totais td { text-align: center; }
    .termo-loja { white-space: pre-line; }
</style>
</head>
<body>
    @include('pdf.partials.marca-dagua')
    @include('pdf.partials.cabecalho')
    {{-- D-66: termo de garantia do conserto, emitido depois da entrega da OS consertada. --}}
    <h2>Termo de garantia do conserto</h2>
    <table class="grade"><tr>
        <td><strong>Ordem de serviço:</strong> {{ $order->protocol() }}</td>
        <td><strong>Entregue em:</strong> {{ $data($term->deliveredAt) }}</td>
        <td><strong>Garantia até:</strong> {{ $fim?->format('d/m/Y') ?? 'a definir' }}</td>
    </tr></table>
    <table>
        <tr><td><strong>Cliente:</strong> {{ $customer?->name ?? '______________________________' }}</td><td><strong>Telefone:</strong> {{ $customer?->phone ?? '________________' }}</td></tr>
        <tr><td colspan="2"><strong>Aparelho:</strong> {{ $aparelho }}@if ($order->device_imei) · IMEI {{ $order->device_imei }}@endif @if ($order->device_color) · {{ $order->device_color }}@endif</td></tr>
        <tr><td colspan="2"><strong>Defeito informado:</strong> {{ $order->reported_defect }}</td></tr>
    </table>

    <table>
        <thead><tr><th>Quant.</th><th>Descrição</th><th class="num">Unitário</th><th class="num">Total</th><th>Garantia até</th></tr></thead>
        <tbody>
            @php($fins = collect($term->items)->keyBy('id'))
            @forelse ($quote?->items ?? [] as $item)
                <tr>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ $item->unit_price->format() }}</td>
                    <td class="num">{{ $item->line_total->format() }}</td>
                    <td>{{ $fins[$item->id]['endsOn'] ?? null ? $fins[$item->id]['endsOn']->format('d/m/Y') : 'a definir' }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Sem orçamento aprovado nesta ordem.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($quote)
        <table class="totais">
            <thead><tr><th>Subtotal</th><th>Desconto</th><th>Total</th></tr></thead>
            <tbody><tr>
                <td>{{ $quote->subtotal_amount->format() }}</td>
                <td>{{ $quote->discount_amount->format() }}</td>
                <td><strong>{{ $quote->total_amount->format() }}</strong></td>
            </tr></tbody>
        </table>
    @endif

    <h2>Prazo da garantia</h2>
    @if ($term->state === 'pending_definition')
        <p>Garantia legal prevista no Código de Defesa do Consumidor (Lei nº 8.078/1990), com o prazo a ser informado pela loja.@if ($term->contractualExtraDays > 0) A loja soma {{ $term->contractualExtraDays }} dias de garantia contratual a esse prazo.@endif</p>
    @else
        <p>Garantia legal de {{ $term->legalDays }} dias, contada de {{ $data($term->legalStart) }} até {{ $data($term->legalEndsOn) }}.@if ($term->contractualExtraDays > 0) Mais {{ $term->contractualExtraDays }} dias de garantia contratual da loja, até {{ $data($term->contractualEndsOn) }}.@endif</p>
    @endif
    <p>A garantia cobre o serviço realizado e as peças trocadas listadas acima. Não cobre danos novos por queda, impacto, contato com líquidos, mau uso ou abertura do aparelho por terceiros. A exclusão dos danos por mau uso não afasta os direitos do consumidor previstos em lei.</p>
    @if ($term->termsText)
        <h2>Termo da loja</h2>
        <p class="termo-loja">{{ $term->termsText }}</p>
    @endif

    <table class="assinaturas">
        <tr>
            <td><div class="linha">{{ $loja }}</div></td>
            <td><div class="linha">{{ $order->delivered_to_name ?: ($customer?->name ?? 'Assinatura do cliente') }}</div></td>
        </tr>
    </table>
    <p class="rodape">Documento emitido em {{ $issuedAt->format('d/m/Y \à\s H:i') }}. Este termo não é nota fiscal. Guarde-o durante todo o prazo da garantia e apresente-o junto com o aparelho.</p>
</body>
</html>
