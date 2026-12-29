<div>
    @if ($can)
        <section class="cartao" aria-labelledby="titulo-comprovante" data-comprovante>
            <h2 id="titulo-comprovante">Entrada do aparelho</h2>
            @if ($feedback !== '')
                <p class="aviso sucesso" role="status">{{ $feedback }}</p>
            @endif
            @if ($signed?->purged_at !== null)
                <p class="dica">Foi assinado em {{ $signed->signed_at->timezone('America/Fortaleza')->format('d/m/Y') }}. A assinatura já foi apagada pelo prazo de guarda.</p>
            @elseif ($signed !== null)
                <p data-assinado>Assinado por <strong>{{ $signed->signer_name }}</strong> em {{ $signed->signed_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }}.</p>
            @endif
            <x-imprimir-termo :url="$url" nome="Comprovante de entrada" arquivo="comprovante-de-entrada.pdf" data-comprovante-imprimir />
            @if ($labelUrl !== null)
                <x-imprimir-termo :url="$labelUrl" nome="Etiqueta do aparelho" arquivo="etiqueta.pdf" data-etiqueta-imprimir />
            @endif
            @if ($ticket)
                <p class="acoes"><button type="button" wire:click="printTicket" wire:loading.attr="disabled" wire:target="printTicket" data-cupom-os><x-icone nome="imprimir" />Imprimir cupom do cliente</button></p>
                @error('ticket') <p class="erro" role="alert">{{ $message }}</p> @enderror
            @endif
            @if ($canSign)
                <details class="mais-detalhes" wire:ignore.self>
                    <summary>Colher a assinatura do cliente na tela</summary>
                    <p class="dica">Mostre os dados da ordem ao cliente antes. O comprovante registra o defeito, o estado do aparelho e os acessórios recebidos.</p>
                    <form wire:submit="sign">
                        <p>
                            <label for="signer-name">Nome de quem assina</label>
                            <input id="signer-name" type="text" maxlength="120" autocomplete="off" wire:model="signerName">
                            @error('signerName') <span class="erro" role="alert">{{ $message }}</span> @enderror
                        </p>
                        <div wire:ignore class="assinatura" data-assinatura>
                            <p id="rotulo-assinatura">Assine com o dedo, a caneta ou o mouse</p>
                            <canvas width="800" height="300" role="img" aria-labelledby="rotulo-assinatura"></canvas>
                            <input type="hidden" wire:model="signature" data-assinatura-valor>
                        </div>
                        @error('signature') <p class="erro" role="alert" data-assinatura-erro>{{ $message }}</p> @enderror
                        <div class="acoes">
                            <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="sign"><x-icone nome="check" />Salvar assinatura</button>
                            <button type="button" data-assinatura-limpar><x-icone nome="lixeira" />Limpar</button>
                        </div>
                        <p class="dica">Depois de salva, a assinatura não pode ser trocada. Quem preferir assina no papel impresso.</p>
                    </form>
                </details>
            @endif
        </section>
    @endif
</div>
