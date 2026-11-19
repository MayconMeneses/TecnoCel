<section class="cartao" aria-labelledby="rel-serv">
    <h3 id="rel-serv">Serviços e garantia</h3>
    <table>
        <caption>Retornos em garantia abertos no período</caption>
        <tbody>
            <tr><th scope="row">Total</th><td data-ind="returns_total">{{ $r->returns['total'] }}</td></tr>
            <tr><th scope="row">Cobertos</th><td data-ind="returns_covered">{{ $r->returns['covered'] }}</td></tr>
            <tr><th scope="row">Não cobertos</th><td data-ind="returns_not_covered">{{ $r->returns['not_covered'] }}</td></tr>
            <tr><th scope="row">Aguardando decisão</th><td data-ind="returns_pending">{{ $r->returns['pending'] }}</td></tr>
        </tbody>
    </table>
    @if ($r->services === [])
        <p class="aviso" role="status">Nenhum serviço concluído no período.</p>
    @else
        <table>
            <caption>Serviços realizados (OS concluídas no período)</caption>
            <thead><tr><th scope="col">Serviço</th><th scope="col">Itens</th><th scope="col">Quantidade</th></tr></thead>
            <tbody>
                @foreach ($r->services as $s)
                    <tr wire:key="serv-{{ md5($s['service']) }}"><td>{{ $s['service'] }}</td><td>{{ $s['items'] }}</td><td>{{ $s['quantity'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
