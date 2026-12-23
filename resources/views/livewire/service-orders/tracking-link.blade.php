<div>
    @if ($can)
        <section class="cartao" aria-labelledby="titulo-acompanhar" data-acompanhar>
            <h2 id="titulo-acompanhar">Link para o cliente</h2>
            @if ($feedback !== '')
                <p class="aviso sucesso" role="status">{{ $feedback }}</p>
            @endif
            @error('tracking') <p class="erro" role="alert">{{ $message }}</p> @enderror
            @if ($url === null)
                <p class="dica">O cliente vê pelo celular a etapa do conserto, a entrega combinada e o orçamento enviado, sem precisar de senha.</p>
                <button type="button" wire:click="createLink" wire:loading.attr="disabled"><x-icone nome="enviar" />Criar link para o cliente</button>
            @else
                <p>
                    <label for="link-cliente">Endereço para enviar</label>
                    <input id="link-cliente" type="text" readonly value="{{ $url }}" data-copiar-origem>
                </p>
                <div class="acoes">
                    <a class="botao principal" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer"><x-icone nome="enviar" />Enviar pelo WhatsApp</a>
                    <button type="button" data-copiar="link-cliente"><x-icone nome="lista" />Copiar link</button>
                    <a class="botao" href="{{ $url }}" target="_blank" rel="noopener noreferrer">Ver como o cliente vê</a>
                    <button type="button" wire:click="revokeLink" wire:confirm="Cancelar o link? O endereço que o cliente recebeu para de abrir."><x-icone nome="bloquear" />Cancelar link</button>
                </div>
                <p class="dica" role="status" data-copiar-aviso></p>
                <p class="dica">Quem tiver o endereço vê a página. Ela deixa de abrir {{ $days }} dias depois da entrega ou do cancelamento.</p>
            @endif
        </section>
    @endif
</div>
