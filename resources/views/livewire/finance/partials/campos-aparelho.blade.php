{{-- D-50: dados do aparelho (venda avulsa e cadastro no estoque). Marca, modelo e estado obrigatorios.
     D-61: tipo, pesquisa e listas de marca, modelo e armazenamento; IMEI so em celular e tablet. --}}
@include('livewire.devices.escolha', [
    'campos' => ['brand' => 'deviceBrand', 'model' => 'deviceModel', 'storage' => 'deviceStorage'],
    'ids' => ['brand' => 'device-brand', 'model' => 'device-model', 'storage' => 'device-storage'],
    'prefixo' => 'aparelho',
])
<div class="campos-linha">
    <p>
        <label for="device-color">Cor (opcional)</label>
        <input id="device-color" type="text" wire:model="deviceColor" autocomplete="off" maxlength="40">
        @error('deviceColor') <span class="erro" role="alert">{{ $message }}</span> @enderror
    </p>
    @if ($picker['type']->hasImei())
        <p>
            <label for="device-imei">IMEI (opcional)</label>
            {{-- O Enter do leitor so confirma o campo: nao envia o formulario. --}}
            <input id="device-imei" type="text" inputmode="numeric" wire:model="deviceImei" wire:keydown.enter.prevent autocomplete="off" maxlength="20" placeholder="15 dígitos">
            <button type="button" class="botao-camera suave" data-camera-para="device-imei" data-camera-tipo="imei"><x-icone nome="camera" />Ler o IMEI pela câmera</button>
            @error('deviceImei') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
    @endif
</div>
<fieldset class="opcoes-grandes opcoes-linha">
    <legend>Estado do aparelho</legend>
    @foreach ($conditions as $c)
        <label><input type="radio" name="deviceCondition" wire:model="deviceCondition" value="{{ $c->value }}"> {{ $c->label() }}</label>
    @endforeach
    @error('deviceCondition') <span class="erro" role="alert">{{ $message }}</span> @enderror
</fieldset>
