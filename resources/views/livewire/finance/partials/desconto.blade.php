{{-- D-120: desconto da venda inteira. Recebe $gross, $discount, $total e $discountError (trait AppliesDiscount). --}}
@if ($discountOpen)
    <div class="desconto-campos" data-desconto>
        <p>
            <label for="cart-desconto">Desconto</label>
            <input id="cart-desconto" type="text" inputmode="decimal" wire:model.live.debounce.400ms="discountValue" maxlength="14" autocomplete="off" placeholder="{{ $discountKind === 'porcentagem' ? 'Ex.: 10' : 'Ex.: 40,00' }}" aria-describedby="cart-desconto-dica" @if ($discountError) aria-invalid="true" @endif>
        </p>
        <fieldset class="desconto-tipo" aria-label="Tipo de desconto">
            <label><input type="radio" name="discountKind" wire:model.live="discountKind" value="valor" aria-label="R$, em reais"> R$</label>
            <label><input type="radio" name="discountKind" wire:model.live="discountKind" value="porcentagem" aria-label="%, em porcentagem"> %</label>
        </fieldset>
    </div>
    <p class="dica" id="cart-desconto-dica">Opcional. Fica registrado no seu nome.</p>
    @if ($discountError) <p class="erro" role="alert">{{ $discountError }}</p> @endif
    <p class="acoes"><button type="button" class="perigo" wire:click="clearDiscount">Tirar desconto</button></p>
@else
    <p class="acoes"><button type="button" class="suave" wire:click="openDiscount" data-dar-desconto>Dar desconto</button></p>
@endif
<div class="conta-venda">
@if ($discount->isPositive())
    <p class="lancamento-linha"><span>Valor</span><span data-cart-valor>{{ $gross->format() }}</span></p>
    <p class="lancamento-linha"><span>Desconto</span><span data-cart-desconto>{{ $discount->format() }}</span></p>
@endif
<p class="lancamento-linha"><span>Total</span><strong data-cart-total>{{ $total->format() }}</strong></p>
</div>
