<div>
    <h1>Abrir ordem de serviço</h1>
    <p>Cliente: <a href="{{ route('clientes.show', ['customer' => $customer->public_id]) }}">{{ $customer->name }}</a> · {{ $customer->phone }}</p>
    {{-- D-39: na tela so o essencial; os opcionais ficam em "Mais detalhes" e o orcamento pode entrar aqui mesmo. --}}
    <form wire:submit="save" class="form-os">
        <div class="campos-linha">
            <p>
                <label for="brand">Marca</label>
                <input id="brand" type="text" wire:model="brand" list="marcas" autocomplete="off" autocapitalize="words" required maxlength="60">
                @error('brand') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="model">Modelo</label>
                <input id="model" type="text" wire:model="model" autocomplete="off" required maxlength="80">
                @error('model') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </div>
        <datalist id="marcas">
            @foreach ($brands as $marca)
                <option value="{{ $marca }}"></option>
            @endforeach
        </datalist>
        <p>
            <label for="reportedDefect">Defeito informado pelo cliente</label>
            <textarea id="reportedDefect" wire:model="reportedDefect" rows="2" required maxlength="1000"></textarea>
            @error('reportedDefect') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <fieldset class="opcoes-grandes">
            <legend>Desbloqueio do aparelho</legend>
            @foreach ($lockOptions as $opcao)
                <label><input type="radio" name="lockStatus" wire:model="lockStatus" value="{{ $opcao->value }}"> {{ $opcao->label() }}</label>
            @endforeach
            <span class="dica">Nunca anote senha, PIN ou padrão.</span>
            @error('lockStatus') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </fieldset>

        @php($detalhesComErro = $errors->hasAny(['imei', 'color', 'physicalCondition', 'accessories', 'expectedDate']))
        <details class="mais-detalhes" @if ($detalhesComErro) open @endif>
            <summary>Mais detalhes (opcional): IMEI, cor, condições, acessórios e prazo</summary>
            <p>
                <label for="imei">IMEI (15 dígitos)</label>
                <input id="imei" type="text" inputmode="numeric" wire:model="imei" autocomplete="off" maxlength="24">
                @error('imei') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="color">Cor</label>
                <input id="color" type="text" wire:model="color" autocomplete="off" maxlength="40">
                @error('color') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="physicalCondition">Condições físicas</label>
                <textarea id="physicalCondition" wire:model="physicalCondition" rows="2" maxlength="1000"></textarea>
                @error('physicalCondition') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="accessories">Acessórios recebidos</label>
                <textarea id="accessories" wire:model="accessories" rows="2" maxlength="500"></textarea>
                @error('accessories') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            <p>
                <label for="expectedDate">Prazo previsto</label>
                <input id="expectedDate" type="date" wire:model="expectedDate">
                @error('expectedDate') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
        </details>

        @include('livewire.service-orders.partials.counter-quote')

        @error('creationKey') <p class="erro" role="alert">{{ $message }}</p> @enderror
        @error('customer') <p class="erro" role="alert">{{ $message }}</p> @enderror
        <div class="acoes">
            <button type="submit" class="principal">Abrir ordem de serviço</button>
            <a class="botao" href="{{ route('ordens.nova') }}">Escolher outro cliente</a>
        </div>
    </form>
</div>
