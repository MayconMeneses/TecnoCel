@php
    $loja = $store?->trade_name ?: 'Loja';
    $aparelho = trim(($order->device_type?->label() ?? 'Celular').' '.$order->device_brand.' '.$order->device_model.($order->device_storage ? ' '.$order->device_storage : ''));
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Comprovante de entrada</title>
<style>
@include('pdf.partials.estilo')
    .grade td { width: 33%; }
    .texto { white-space: pre-line; }
    .assinaturas td { vertical-align: bottom; }
    .espaco { height: 26mm; }
    .assinatura { max-width: 70mm; max-height: 26mm; }
</style>
</head>
<body>
    @include('pdf.partials.marca-dagua')
    @include('pdf.partials.cabecalho')
    {{-- D-101: comprovante de entrada do aparelho, para o cliente assinar na tela ou no papel. --}}
    <h2>Comprovante de entrada do aparelho</h2>
    <table class="grade"><tr>
        <td><strong>Ordem de serviço:</strong> {{ $order->protocol() }}</td>
        <td><strong>Entrada em:</strong> {{ $order->received_at->timezone($timezone)->format('d/m/Y H:i') }}</td>
        <td><strong>Recebido por:</strong> {{ $order->receivedBy->name }}</td>
    </tr></table>
    <table>
        <tr><td><strong>Cliente:</strong> {{ $customer?->name ?? '______________________________' }}</td><td><strong>Telefone:</strong> {{ $customer?->phone ?? '________________' }}</td></tr>
        <tr><td colspan="2"><strong>Aparelho:</strong> {{ $aparelho }}@if ($order->device_color) · {{ $order->device_color }}@endif</td></tr>
        <tr><td colspan="2"><strong>IMEI:</strong> {{ $order->device_imei ?? 'não informado' }}</td></tr>
    </table>
    <h2>Como o aparelho chegou</h2>
    <table>
        <tr><td><strong>Defeito informado pelo cliente:</strong> <span class="texto">{{ $order->reported_defect }}</span></td></tr>
        <tr><td><strong>Condições físicas:</strong> <span class="texto">{{ $order->physical_condition ?? 'não informadas' }}</span></td></tr>
        <tr><td><strong>Acessórios recebidos:</strong> <span class="texto">{{ $order->accessories ?? 'nenhum informado' }}</span></td></tr>
        <tr><td><strong>Desbloqueio:</strong> {{ $order->lock_access_status->label() }}</td></tr>
        @if ($order->expected_at !== null)
            <tr><td><strong>Entrega combinada:</strong> {{ \App\Domain\ServiceOrders\DeliverySlot::label($order->expected_at) }}</td></tr>
        @endif
    </table>
    <p>O cliente confere e confirma que deixou o aparelho na loja com o defeito, o estado e os acessórios descritos acima.</p>

    <table class="assinaturas">
        <tr>
            <td class="espaco"></td>
            <td class="espaco">@if ($signatureImage)<img class="assinatura" src="{{ $signatureImage }}" alt="Assinatura do cliente">@endif</td>
        </tr>
        <tr>
            <td><div class="linha">{{ $loja }}</div></td>
            <td><div class="linha">{{ $signature?->signer_name ?? $customer?->name ?? 'Assinatura do cliente' }}</div></td>
        </tr>
    </table>
    @if ($signature && $signatureImage)
        <p class="rodape">Assinado na tela em {{ $signature->signed_at->timezone($timezone)->format('d/m/Y \à\s H:i') }}.</p>
    @endif
    <p class="rodape">Documento emitido em {{ $issuedAt->format('d/m/Y \à\s H:i') }}. Este comprovante não é nota fiscal nem termo de garantia. Guarde-o até retirar o aparelho.</p>
</body>
</html>
