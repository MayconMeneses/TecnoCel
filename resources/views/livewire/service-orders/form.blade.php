<div>
    <h1>Abrir ordem de serviço</h1>
    <p>Cliente: <a href="{{ route('clientes.show', ['customer' => $customer->public_id]) }}">{{ $customer->name }}</a> · {{ $customer->phone }}</p>
    <form wire:submit="save">
        <p>
            <label for="brand">Marca do aparelho</label>
            <input id="brand" type="text" wire:model="brand" autocomplete="off" required maxlength="60">
            @error('brand') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="model">Modelo</label>
            <input id="model" type="text" wire:model="model" autocomplete="off" required maxlength="80">
            @error('model') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="imei">IMEI (opcional, 15 dígitos)</label>
            <input id="imei" type="text" inputmode="numeric" wire:model="imei" autocomplete="off" maxlength="24">
            @error('imei') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="color">Cor (opcional)</label>
            <input id="color" type="text" wire:model="color" autocomplete="off" maxlength="40">
            @error('color') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="reportedDefect">Defeito informado pelo cliente</label>
            <textarea id="reportedDefect" wire:model="reportedDefect" rows="3" required maxlength="1000"></textarea>
            @error('reportedDefect') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="physicalCondition">Condições físicas do aparelho (opcional)</label>
            <textarea id="physicalCondition" wire:model="physicalCondition" rows="3" maxlength="1000"></textarea>
            @error('physicalCondition') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="accessories">Acessórios recebidos (opcional)</label>
            <textarea id="accessories" wire:model="accessories" rows="2" maxlength="500"></textarea>
            @error('accessories') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="lockStatus">Desbloqueio do aparelho</label>
            <select id="lockStatus" wire:model="lockStatus">
                @foreach ($lockOptions as $opcao)
                    <option value="{{ $opcao->value }}">{{ $opcao->label() }}</option>
                @endforeach
            </select>
            <span class="dica">Registre só se há desbloqueio. Nunca anote senha, PIN ou padrão.</span>
            @error('lockStatus') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="expectedDate">Prazo previsto (opcional)</label>
            <input id="expectedDate" type="date" wire:model="expectedDate">
            @error('expectedDate') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        @error('creationKey') <p class="erro" role="alert">{{ $message }}</p> @enderror
        @error('customer') <p class="erro" role="alert">{{ $message }}</p> @enderror
        <div class="acoes">
            <button type="submit" class="principal">Abrir ordem de serviço</button>
            <a class="botao" href="{{ route('ordens.nova') }}">Escolher outro cliente</a>
        </div>
    </form>
</div>
