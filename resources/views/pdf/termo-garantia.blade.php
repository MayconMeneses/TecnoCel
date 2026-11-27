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
    @page { margin: 13mm 15mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #1b1f24; line-height: 1.32; }
    h1 { font-size: 15pt; margin: 0 0 2mm; color: #0b4f9c; }
    h2 { font-size: 10.5pt; margin: 4mm 0 1.5mm; color: #0b4f9c; border-bottom: 1px solid #c9d3df; padding-bottom: 1mm; }
    .cabeca-tabela { width: 100%; margin: 0 0 4mm; border-collapse: collapse; border-bottom: 2px solid #0b4f9c; }
    .cabeca-tabela td { border: none; padding: 0 0 3mm; vertical-align: middle; }
    .cabeca-dados p, .dados p { margin: 0.5mm 0; }
    .cabeca-logo { width: 45mm; text-align: right; }
    .cabeca-logo img { max-width: 45mm; max-height: 24mm; }
    .faixa { background: #eef3f9; padding: 2.5mm 3mm; margin: 3mm 0; }
    .faixa span { margin-right: 6mm; }
    table { width: 100%; border-collapse: collapse; margin-top: 3mm; }
    th, td { border: 1px solid #c9d3df; padding: 2mm; text-align: left; }
    th { background: #eef3f9; font-size: 9pt; }
    .num { text-align: right; white-space: nowrap; }
    ul { margin: 1mm 0 0 0; padding-left: 5mm; }
    li { margin: 0.4mm 0; }
    ol { margin: 1mm 0 0 0; padding-left: 5mm; }
    .quebra { page-break-before: always; }
    .assinaturas { width: 100%; margin-top: 12mm; }
    .assinaturas td { border: none; width: 50%; padding: 0 4mm; text-align: center; vertical-align: top; }
    .linha { border-top: 1px solid #1b1f24; margin: 0 4mm 1mm; padding-top: 1mm; }
    .rodape { margin-top: 5mm; font-size: 8pt; color: #5b6573; }
    /* Marca d'agua: fixa, repete em todas as paginas, atras do texto (vem antes no documento). */
    .marca-dagua { position: fixed; z-index: -1; }
    .marca-dagua img { display: block; }
</style>
</head>
<body>
    @if ($watermark)
        <div class="marca-dagua" style="top: {{ $watermark['top'] }}mm; left: {{ $watermark['left'] }}mm;"><img src="{{ $watermark['uri'] }}" alt="" style="width: {{ $watermark['width'] }}mm; height: {{ $watermark['height'] }}mm;"></div>
    @endif
    {{-- Pagina 1: comprovante da venda --}}
    <table class="cabeca-tabela"><tr>
        <td class="cabeca-dados">
            <h1>{{ $loja }}</h1>
            @if ($store?->legal_name)<p>{{ $store->legal_name }}</p>@endif
            @if ($store?->tax_id)<p>CNPJ/CPF: {{ $store->tax_id }}</p>@endif
            @if ($store?->address)<p>{{ $store->address }}</p>@endif
            @if ($store?->phone)<p>Telefone: {{ $store->phone }}</p>@endif
        </td>
        {{-- D-57: logotipo da loja no espaco em branco a direita do cabecalho. --}}
        <td class="cabeca-logo">@if ($logo)<img src="{{ $logo }}" alt="Logotipo">@endif</td>
    </tr></table>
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
                <td class="num">{{ $sale->amount->format() }}</td>
            </tr>
        </tbody>
    </table>
    <p class="faixa"><strong>Total:</strong> {{ $sale->amount->format() }} · <strong>Forma de pagamento:</strong> {{ $sale->method->label() }}</p>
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
