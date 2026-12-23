@extends('acompanhar.base')
@section('titulo', 'Acompanhe o seu conserto')
@section('conteudo')
    <header class="acompanhar-loja">
        @if ($p->storeLogo)
            <img src="{{ $p->storeLogo }}" alt="">
        @endif
        <p>{{ $p->storeName }}</p>
    </header>

    <section class="cartao acompanhar-situacao">
        <p class="dica">Ordem de serviço {{ $p->protocol }} · {{ $p->device }}</p>
        <h1>{{ $p->status }}</h1>
        <p>{{ $p->message }}</p>
        @if ($p->steps !== [])
            <ol class="acompanhar-etapas" aria-label="Etapas do conserto">
                @foreach ($p->steps as $etapa)
                    <li data-estado="{{ $etapa['state'] }}" @if ($etapa['state'] === 'current') aria-current="step" @endif>
                        <span class="marcador" aria-hidden="true">@if ($etapa['state'] === 'done')<x-icone nome="check" />@endif</span>
                        <span>{{ $etapa['label'] }}@if ($etapa['state'] === 'done')<span class="sr-only"> (concluída)</span>@endif</span>
                    </li>
                @endforeach
            </ol>
        @endif
        <dl class="acompanhar-datas">
            <div><dt>Recebido em</dt><dd>{{ $p->receivedOn }}</dd></div>
            @if ($p->expectedOn)
                <div><dt>Entrega combinada</dt><dd>{{ $p->expectedOn }}</dd></div>
            @endif
            @if ($p->deliveredOn)
                <div><dt>Entregue em</dt><dd>{{ $p->deliveredOn }}</dd></div>
            @endif
        </dl>
    </section>

    @if ($p->quote)
        <section class="cartao" aria-labelledby="titulo-orcamento">
            <h2 id="titulo-orcamento">Orçamento {{ $p->quote->status === \App\Domain\Quotes\Enums\QuoteStatus::Approved ? 'aprovado' : 'enviado' }}</h2>
            <ul class="acompanhar-itens">
                @foreach ($p->quote->items as $item)
                    <li>
                        <span>{{ $item->description }}@if ($item->quantity > 1) <span class="dica">({{ $item->quantity }} unidades)</span>@endif</span>
                        <span>{{ $item->line_total->format() }}</span>
                    </li>
                @endforeach
                @unless ($p->quote->discount_amount->isZero())
                    <li><span>Desconto</span><span>- {{ $p->quote->discount_amount->format() }}</span></li>
                @endunless
                <li class="total"><span>Total</span><span>{{ $p->quote->total_amount->format() }}</span></li>
            </ul>
        </section>
    @endif

    @if ($p->contactUrl)
        <p><a class="botao principal acompanhar-contato" href="{{ $p->contactUrl }}" rel="noopener noreferrer">{{ $p->contactLabel }}</a></p>
    @endif
@endsection
