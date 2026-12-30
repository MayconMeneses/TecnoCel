@php
    $loja = $store?->trade_name ?: 'Loja';
    $aparelho = trim($sale->device_brand.' '.$sale->device_model.($sale->device_storage ? ' '.$sale->device_storage : ''));
    $prazo = $condition->warrantyLabel();
@endphp
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Termo de garantia</title>
<style>
@include('pdf.partials.estilo')
</style>
</head>
<body>
    @include('pdf.partials.marca-dagua')
    {{-- Pagina 1: comprovante da venda --}}
    @include('pdf.partials.cabecalho')
    <h2>Comprovante de venda</h2>
    <p class="faixa">
        <span><strong>Garantia:</strong> {{ $prazo }}</span>
        <span><strong>Data da compra:</strong> {{ $boughtAt->format('d/m/Y') }}</span>
        <span><strong>Válida até:</strong> {{ $validUntil->format('d/m/Y') }}</span>
    </p>
    <div class="dados">
        <p><strong>Cliente:</strong> {{ $customer?->name ?? '______________________________________' }}</p>
        <p><strong>Telefone:</strong> {{ $customer?->phone ?? '______________________' }}</p>
    </div>
    <table>
        <thead><tr><th>Quant.</th><th>Descrição</th><th class="num">Unitário</th><th class="num">Total</th></tr></thead>
        <tbody>
            <tr>
                <td>{{ $sale->quantity }}</td>
                <td>{{ $aparelho }} ({{ $condition->label() }})@if ($sale->device_color), {{ $sale->device_color }}@endif<br>IMEI: {{ $sale->device_imei ?? 'não informado' }}</td>
                <td class="num">{{ $sale->unit_price->format() }}</td>
                <td class="num">{{ $sale->amount->add($sale->discount_amount)->format() }}</td>
            </tr>
        </tbody>
    </table>
    <p class="faixa">@if ($sale->discount_amount->isPositive())<strong>Desconto:</strong> {{ $sale->discount_amount->format() }} · @endif<strong>Total:</strong> {{ $sale->amount->format() }} · <strong>Forma de pagamento:</strong> {{ $sale->method?->label() ?? 'Fiado' }}@if ($resumo = \App\Domain\Finance\Card\PaymentSummary::forSale($sale)) · {{ $resumo }}@endif</p>
    <p class="rodape">Este comprovante não é nota fiscal. O termo de garantia está na página seguinte.</p>

    {{-- Pagina 2: termo de garantia --}}
    <div class="quebra"></div>
    <table class="cabeca-tabela"><tr>
        <td class="cabeca-dados">
            <h1>Termo de garantia</h1>
            <p><strong>{{ $loja }}</strong> · {{ $aparelho }}</p>
        </td>
        <td class="cabeca-logo">@if ($logo)<img src="{{ $logo }}" alt="Logotipo">@endif</td>
    </tr></table>
    <p class="faixa">
        <span><strong>Prazo de garantia:</strong> {{ $prazo }}</span>
        <span><strong>De</strong> {{ $boughtAt->format('d/m/Y') }} <strong>a</strong> {{ $validUntil->format('d/m/Y') }}</span>
    </p>
    <p>A {{ $loja }} concede garantia de {{ $prazo }} ao aparelho {{ $aparelho }} ({{ mb_strtolower($condition->label()) }}), IMEI {{ $sale->device_imei ?? 'não informado' }}, contada a partir da data da compra, nas condições descritas abaixo.</p>

    <h2>1. O que a garantia cobre</h2>
    <ul>
        <li>Defeitos de fabricação que se manifestem dentro do prazo de garantia.</li>
        <li>Falhas de funcionamento que não tenham sido causadas por mau uso.</li>
        <li>Defeitos internos de hardware comprovadamente decorrentes de fabricação.</li>
        <li>Os itens acima valem para o aparelho sem sinais de dano físico, de contato com líquidos ou de intervenção indevida.</li>
    </ul>

    <h2>2. O que a garantia não cobre</h2>
    <ul>
        <li>Tela quebrada, trincada ou danificada por queda, impacto ou pressão.</li>
        <li>Danos causados por contato com água, outros líquidos ou umidade.</li>
        <li>Aparelho amassado, empenado ou com sinais de queda.</li>
        <li>Danos causados por carregadores, cabos ou acessórios inadequados.</li>
        <li>Defeitos decorrentes de mau uso, negligência ou acidente.</li>
        <li>Danos causados por abertura, reparo ou modificação feitos por pessoas não autorizadas.</li>
        <li>Danos causados por oscilação elétrica ou uso inadequado de energia.</li>
        <li>Problemas de software causados por alterações indevidas, aplicativos maliciosos ou modificações no sistema, quando não relacionados a defeito coberto por esta garantia.</li>
    </ul>

    <h2>3. Condições gerais</h2>
    <ol>
        <li>Para solicitar a garantia, o cliente deve apresentar este termo ou o comprovante de compra, junto com o aparelho.</li>
        <li>O aparelho passará por avaliação técnica para identificar a origem do defeito.</li>
        <li>Confirmado defeito coberto por esta garantia, a loja adotará as providências cabíveis, conforme a legislação aplicável.</li>
        <li>A exclusão dos danos causados por mau uso não afasta os direitos do consumidor previstos em lei.</li>
        <li>O prazo desta garantia é de {{ $prazo }}, sem prejuízo da garantia legal prevista no Código de Defesa do Consumidor (Lei nº 8.078/1990).</li>
    </ol>

    <table class="assinaturas">
        <tr>
            <td><div class="linha">{{ $loja }}</div></td>
            <td><div class="linha">{{ $customer?->name ?? 'Assinatura do cliente' }}</div></td>
        </tr>
    </table>
    <p class="rodape">Documento emitido em {{ $issuedAt->format('d/m/Y \à\s H:i') }}. Guarde este termo durante todo o prazo da garantia.</p>
</body>
</html>
