<div>
    <x-titulo icone="loja">Dados da loja</x-titulo>
    @if ($message !== '')
        <p class="aviso sucesso" role="status">{{ $message }}</p>
    @endif
    <form wire:submit="save">
        <p>
            <label for="tradeName">Nome fantasia</label>
            <input id="tradeName" type="text" wire:model="tradeName" autocomplete="off" required maxlength="120">
            @error('tradeName') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="legalName">Razão social (opcional)</label>
            <input id="legalName" type="text" wire:model="legalName" autocomplete="off" maxlength="160">
            @error('legalName') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="taxId">CNPJ ou CPF da loja (opcional)</label>
            <input id="taxId" type="text" wire:model="taxId" autocomplete="off" maxlength="18">
            @error('taxId') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="phone">Telefone da loja (opcional)</label>
            <input id="phone" type="tel" wire:model="phone" autocomplete="off" maxlength="20">
            @error('phone') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="address">Endereço da loja (opcional)</label>
            <input id="address" type="text" wire:model="address" autocomplete="off" maxlength="300">
            @error('address') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <div class="acoes">
            <button type="submit" class="principal"><x-icone nome="salvar" />Salvar dados da loja</button>
        </div>
    </form>
    <livewire:settings.store-logo-form />
    <livewire:settings.warranty-terms-form />
    <livewire:settings.order-label-form />
    @can('printer.configure')
        <section aria-labelledby="titulo-cupom">
            <h2 id="titulo-cupom">Impressora de cupom</h2>
            <p class="acoes"><a class="botao suave" href="{{ route('impressoras.index') }}"><x-icone nome="imprimir" />Abrir impressora de cupom</a></p>
        </section>
    @endcan
    <livewire:settings.after-sales-toggle />
</div>
