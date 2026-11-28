{{-- Orcamento na abertura (D-39): valores cobrados do cliente; o custo da peca para a loja fica no livro de custos. --}}
<section class="orcamento-balcao" aria-labelledby="titulo-orcamento-balcao">
    <h2 id="titulo-orcamento-balcao">Orçamento</h2>
    <label class="caixa-grande"><input type="checkbox" wire:model.live="quote.enabled"> Lançar orçamento agora (peça e mão de obra)</label>
    @if ($quote->enabled)
        <p>
            <label for="quote-tecnico">Técnico responsável</label>
            <select id="quote-tecnico" wire:model="quote.technicianId">
                <option value="">Escolha o técnico</option>
                @foreach ($technicians as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>
            @error('quote.technicianId') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <div class="campos-linha">
            <p>
                <label for="quote-labor-desc">Mão de obra (serviço)</label>
                <input id="quote-labor-desc" type="text" wire:model="quote.laborDescription" placeholder="Ex.: troca de tela" autocomplete="off" maxlength="200">
                @error('quote.laborDescription') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="quote-labor-price">Valor da mão de obra (R$)</label>
                <input id="quote-labor-price" type="text" inputmode="decimal" wire:model="quote.laborPrice" placeholder="0,00" autocomplete="off" maxlength="14">
                @error('quote.laborPrice') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        <div class="campos-linha">
            <p>
                <label for="quote-part-desc">Peça (opcional)</label>
                <input id="quote-part-desc" type="text" wire:model="quote.partDescription" placeholder="Ex.: tela original" autocomplete="off" maxlength="200">
                @error('quote.partDescription') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="quote-part-price">Valor da peça (R$, opcional)</label>
                <input id="quote-part-price" type="text" inputmode="decimal" wire:model="quote.partPrice" placeholder="0,00" autocomplete="off" maxlength="14" aria-describedby="quote-part-price-dica">
                <span class="dica" id="quote-part-price-dica">É o valor cobrado do cliente, não o custo da loja. Em branco, a peça entra sem valor separado (já está na mão de obra).</span>
                @error('quote.partPrice') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        @error('quote.items') <p class="erro" role="alert">{{ $message }}</p> @enderror
        <label class="caixa-grande"><input type="checkbox" wire:model.live="quote.approvedNow"> Cliente aprovou agora, no balcão</label>
        @if ($quote->approvedNow)
            <p>
                <label for="quote-approver">Quem aprovou</label>
                <input id="quote-approver" type="text" wire:model="quote.approvedByName" autocomplete="off" maxlength="120">
                @error('quote.approvedByName') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <fieldset class="opcoes-grandes">
                <legend>Peça</legend>
                <label><input type="radio" name="partAvailability" wire:model="quote.partAvailability" value="available"> Disponível: vai para o conserto</label>
                <label><input type="radio" name="partAvailability" wire:model="quote.partAvailability" value="to_obtain"> A pedir: aguarda a peça</label>
                @error('quote.partAvailability') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </fieldset>
        @else
            <p class="dica">Sem a aprovação agora, o orçamento fica aguardando o cliente. Pagamento só depois de aprovado.</p>
        @endif
    @endif
</section>
