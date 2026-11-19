<section class="cartao" aria-labelledby="titulo-pos-venda" data-after-sales>
    <h2 id="titulo-pos-venda">Pós-venda por WhatsApp</h2>
    <p>Mensagem automática 7 dias depois da entrega, só para clientes que autorizaram. Cada mensagem pode ter custo na Meta: ligue só depois de confirmar o valor.</p>
    @if ($message !== '')
        <p class="aviso sucesso" role="status">{{ $message }}</p>
    @endif
    <p data-after-sales-state>Situação: <strong>{{ $enabled ? 'ligado' : 'desligado' }}</strong></p>
    <button type="button" wire:click="toggle" wire:loading.attr="disabled" wire:confirm="{{ $enabled ? 'Desligar o pós-venda automático?' : 'Ligar o pós-venda automático? As mensagens podem ter custo.' }}">{{ $enabled ? 'Desligar' : 'Ligar' }}</button>
</section>
