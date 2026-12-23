<div>
    <x-titulo icone="ordens">Abrir ordem de serviço</x-titulo>
    <p>Cliente: <a href="{{ route('clientes.show', ['customer' => $customer->public_id]) }}">{{ $customer->name }}</a> · {{ $customer->phone }}</p>
    {{-- D-39: na tela so o essencial; os opcionais ficam em "Mais detalhes" e o orcamento pode entrar aqui mesmo. --}}
    <form wire:submit="save" class="form-os">
        @include('livewire.devices.escolha', [
            'campos' => ['brand' => 'brand', 'model' => 'model', 'storage' => 'storage'],
            'ids' => ['brand' => 'brand', 'model' => 'model', 'storage' => 'storage'],
            'prefixo' => 'os-aparelho',
            'digitar' => $typedDevice,
        ])
        <p>
            <label for="reportedDefect">Defeito informado pelo cliente</label>
            <textarea id="reportedDefect" wire:model="reportedDefect" rows="2" required maxlength="1000"></textarea>
            @error('reportedDefect') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <fieldset class="opcoes-grandes">
            <legend>Desbloqueio do aparelho</legend>
            @foreach ($lockOptions as $opcao)
                <label><input type="radio" name="lockStatus" wire:model.live="lockStatus" value="{{ $opcao->value }}"> {{ $opcao->label() }}</label>
            @endforeach
            @error('lockStatus') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </fieldset>
        {{-- D-70/D-76: sempre na tela; escrever marca "cliente informou". Guardada criptografada, vista so pelo tecnico da OS e pelo administrador, apagada no fim da garantia (D-71). --}}
        <p data-campo-desbloqueio>
            <label for="unlock-code">Senha de desbloqueio: numérica, padrão ou letras (opcional)</label>
            <input id="unlock-code" type="text" wire:model.blur.live="unlockCode" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="60" aria-describedby="unlock-code-dica" placeholder="Ex.: 1234, 1-4-7-8-9 ou abcd">
            <span class="dica" id="unlock-code-dica">Padrão: os pontos de 1 a 9, como no teclado do telefone. Escrever aqui já marca que o cliente informou o desbloqueio. Fica protegida: só o técnico da ordem e o administrador veem, e ela é apagada no fim da garantia do conserto.</span>
            @error('unlockCode') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>

        {{-- D-105: o opcional fica recolhido. A chave muda quando ha algo preenchido ou erro aqui dentro: o bloco nasce aberto. --}}
        @php($detalhesAbertos = $photos !== [] || trim($imei.$color.$physicalCondition.$accessories.$expectedDate.$expectedTime) !== '' || $errors->hasAny(['photo', 'photos', 'imei', 'color', 'physicalCondition', 'accessories', 'expectedDate', 'expectedTime']))
        <details class="mais-detalhes" @if ($detalhesAbertos) open @endif wire:ignore.self wire:key="mais-detalhes-{{ $detalhesAbertos ? 'aberto' : 'recolhido' }}" data-mais-detalhes>
            <summary>Mais detalhes (opcional): fotos, entrega combinada, IMEI, cor, condições e acessórios</summary>
            @includeWhen($canAddPhotos, 'livewire.service-orders.partials.intake-photos')

            {{-- D-77/D-105: entrega combinada; com hora, o aviso aparece 60 minutos antes em todas as telas. --}}
            <fieldset data-entrega-combinada>
                <legend>Entrega combinada (opcional)</legend>
                <div class="entrega-campos">
                    <p>
                        <label for="expectedDate">Dia da entrega</label>
                        <input id="expectedDate" type="date" wire:model="expectedDate">
                    </p>
                    <p>
                        <label for="expectedTime">Hora da entrega</label>
                        <input id="expectedTime" type="time" wire:model="expectedTime" aria-describedby="expected-dica">
                    </p>
                </div>
                @error('expectedDate') <span class="erro" role="alert">{{ $message }}</span> @enderror
                <span class="dica" id="expected-dica">Com hora, o sistema avisa 60 minutos antes.</span>
            </fieldset>
            @if ($picker['type']->hasImei())
                <p>
                    <label for="imei">IMEI (15 dígitos)</label>
                    <input id="imei" type="text" inputmode="numeric" wire:model="imei" autocomplete="off" maxlength="24">
                    <button type="button" class="botao-camera suave" data-camera-para="imei" data-camera-tipo="imei"><x-icone nome="camera" />Ler o IMEI pela câmera</button>
                    @error('imei') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            @endif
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
        </details>

        @include('livewire.service-orders.partials.counter-quote')

        @error('creationKey') <p class="erro" role="alert">{{ $message }}</p> @enderror
        @error('customer') <p class="erro" role="alert">{{ $message }}</p> @enderror
        <div class="acoes">
            <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="photo,save"><x-icone nome="mais" />Abrir ordem de serviço</button>
            <a class="botao" href="{{ route('ordens.nova') }}">Escolher outro cliente</a>
        </div>
    </form>
</div>
