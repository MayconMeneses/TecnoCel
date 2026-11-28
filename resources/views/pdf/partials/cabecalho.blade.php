{{-- Cabecalho com os dados da loja e o logotipo a direita (D-57), comum aos termos. --}}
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
