@extends('layouts.app')
@section('titulo', 'Sua mensalidade')
@section('icone', 'cartao')
@section('conteudo')
    @if ($resumo === null)
        <section class="cartao" data-mensalidade-vazia>
            <p>Os dados da mensalidade ainda não chegaram do painel do {{ config('tecnocel.name') }}. Eles são atualizados a cada 5 minutos; volte daqui a pouco.</p>
        </section>
    @else
        <section class="cartao" aria-labelledby="titulo-situacao" data-mensalidade>
            <h2 id="titulo-situacao">{{ $resumo['situacao'] }}</h2>
            @if ($resumo['semCobranca'])
                <p class="aviso sucesso" role="status" data-sem-cobranca>Esta loja está sem cobrança no momento: não há nada para pagar e ela não é bloqueada por pagamento.</p>
            @elseif ($resumo['bloqueada'])
                <p class="aviso erro" role="alert">A loja está bloqueada por falta de pagamento. Só esta tela e a consulta das ordens de serviço estão abertas até o pagamento ser confirmado.</p>
            @elseif ($resumo['status'] === 'past_due' && $resumo['prazo'])
                <p class="aviso" role="status">O pagamento está atrasado. Pague até {{ $resumo['prazo'] }} para a loja não ser bloqueada.</p>
            @elseif ($resumo['status'] === 'trial' && $resumo['vencimento'])
                <p>O período de teste vai até {{ $resumo['vencimento'] }}. Para continuar usando depois disso, assine a mensalidade.</p>
            @endif
            <dl data-mensalidade-dados>
                @if ($resumo['valor'])
                    <dt>Valor por mês</dt><dd data-valor>{{ $resumo['valor'] }}</dd>
                @endif
                @if ($resumo['plano'])
                    <dt>Plano</dt><dd>{{ $resumo['plano'] }}</dd>
                @endif
                @if ($resumo['vencimento'] && $resumo['status'] !== 'trial' && ! $resumo['semCobranca'])
                    <dt>{{ $resumo['status'] === 'active' ? 'Próxima cobrança' : 'Vencimento' }}</dt><dd data-vencimento>{{ $resumo['vencimento'] }}</dd>
                @endif
                <dt>Cobrança automática</dt><dd>{{ $resumo['automatica'] ? 'Ligada no Mercado Pago' : 'Desligada' }}</dd>
                @if ($resumo['atualizado'])
                    <dt>Atualizado em</dt><dd>{{ $resumo['atualizado'] }}</dd>
                @endif
            </dl>
            @if ($resumo['falhou'])
                <p class="aviso" role="status">A última consulta ao painel não respondeu; estes são os dados da consulta anterior.</p>
            @endif
            @if ($resumo['pagar'])
                <form method="POST" action="{{ route('mensalidade.pagar') }}" data-pagar>
                    @csrf
                    <button type="submit" class="botao"><x-icone nome="cartao" />Pagar no Mercado Pago</button>
                </form>
                <p>O pagamento abre no Mercado Pago. Depois de pago, a loja é liberada em até 5 minutos.</p>
            @endif
        </section>
    @endif
@endsection
