{{-- D-50: dados do aparelho celular (venda avulsa e cadastro no estoque). Marca, modelo e estado obrigatorios. --}}
<div class="campos-linha">
    <p>
        <label for="device-brand">Marca</label>
        <input id="device-brand" type="text" wire:model="deviceBrand" autocomplete="off" maxlength="60" placeholder="Ex.: Samsung">
        @error('deviceBrand') <span class="erro" role="alert">{{ $message }}</span> @enderror
    </p>
    <p>
        <label for="device-model">Modelo</label>
        <input id="device-model" type="text" wire:model="deviceModel" autocomplete="off" maxlength="80" placeholder="Ex.: Galaxy A15">
        @error('deviceModel') <span class="erro" role="alert">{{ $message }}</span> @enderror
    </p>
    <p>
        <label for="device-storage">Armazenamento (opcional)</label>
        <input id="device-storage" type="text" wire:model="deviceStorage" autocomplete="off" maxlength="20" placeholder="Ex.: 128 GB">
        @error('deviceStorage') <span class="erro" role="alert">{{ $message }}</span> @enderror
    </p>
    <p>
        <label for="device-color">Cor (opcional)</label>
        <input id="device-color" type="text" wire:model="deviceColor" autocomplete="off" maxlength="40">
        @error('deviceColor') <span class="erro" role="alert">{{ $message }}</span> @enderror
    </p>
    <p>
        <label for="device-imei">IMEI (opcional)</label>
        {{-- O Enter do leitor so confirma o campo: nao envia o formulario. --}}
        <input id="device-imei" type="text" inputmode="numeric" wire:model="deviceImei" wire:keydown.enter.prevent autocomplete="off" maxlength="20" placeholder="15 dígitos">
        <button type="button" class="botao-camera" data-camera-para="device-imei">Ler pela câmera</button>
        @error('deviceImei') <span class="erro" role="alert">{{ $message }}</span> @enderror
    </p>
</div>
<fieldset class="opcoes-grandes opcoes-linha">
    <legend>Estado do aparelho</legend>
    @foreach ($conditions as $c)
        <label><input type="radio" name="deviceCondition" wire:model="deviceCondition" value="{{ $c->value }}"> {{ $c->label() }}</label>
    @endforeach
    @error('deviceCondition') <span class="erro" role="alert">{{ $message }}</span> @enderror
</fieldset>
