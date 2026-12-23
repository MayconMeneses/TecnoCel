{{-- D-61: escolha do aparelho. Tipo, pesquisa, marca e modelo (com listas para escolher ou digitar) e as capacidades
     do modelo escolhido. Parametros: $picker (PicksDevice::devicePicker), $campos (propriedades da tela), $ids (ids dos
     campos de texto) e $prefixo (ids da escolha). $digitar (D-105, so na abertura da OS): falso esconde marca e modelo
     ate a pessoa pedir; sem o parametro, os campos ficam sempre a vista. --}}
@php($semModelo = $picker['searching'] && $picker['results'] === [] && $picker['suggestion'] === null)
@php($mostrarCampos = ($digitar ?? true) || $semModelo || $errors->hasAny([$campos['brand'], $campos['model'], $campos['storage']]))
@php($escolhido = trim($this->{$campos['brand']}.' '.$this->{$campos['model']}))
<div class="escolha-aparelho" data-escolha-aparelho>
    <fieldset class="opcoes-grandes opcoes-linha">
        <legend>Tipo do aparelho</legend>
        @foreach ($picker['types'] as $t)
            <label><input type="radio" name="{{ $prefixo }}-tipo" wire:model.live="deviceType" value="{{ $t->value }}"> {{ $t->label() }}</label>
        @endforeach
        @error('deviceType') <span class="erro" role="alert">{{ $message }}</span> @enderror
    </fieldset>
    <p>
        <label for="{{ $prefixo }}-pesquisa">Pesquisar marca e modelo</label>
        <input id="{{ $prefixo }}-pesquisa" type="search" wire:model.live.debounce.300ms="deviceSearch" autocomplete="off" maxlength="60" placeholder="Ex.: A15, iPhone 13, G54">
    </p>
    @if ($picker['results'] !== [])
        <ul class="aparelho-resultados lista-sugestoes" aria-label="Modelos encontrados">
            @foreach ($picker['results'] as $r)
                @php($chave = \App\Livewire\Devices\PicksDevice::deviceKey($r['brand'], $r['model']))
                <li wire:key="{{ $prefixo }}-r-{{ $chave }}">
                    <button type="button" wire:click="pickDevice('{{ $chave }}')"><span class="dica">{{ $r['brand'] }}</span> {{ $r['model'] }}</button>
                </li>
            @endforeach
        </ul>
    @elseif ($picker['suggestion'] !== null)
        <p class="aparelho-sugestao" role="status" data-sugestao>Você quis dizer
            <button type="button" wire:click="useDeviceSuggestion">{{ $picker['suggestion'] }}</button>?
            Toque para ver os modelos.
        </p>
    @elseif ($picker['searching'])
        <p class="dica" role="status">Nenhum modelo na lista. Escreva a marca e o modelo abaixo: ele fica guardado para a próxima vez.</p>
    @endif
    @if ($mostrarCampos)
    <div class="campos-linha">
        <p>
            <label for="{{ $ids['brand'] }}">Marca</label>
            <input id="{{ $ids['brand'] }}" type="text" wire:model.live.debounce.400ms="{{ $campos['brand'] }}" list="{{ $prefixo }}-marcas" autocomplete="off" autocapitalize="words" maxlength="60" placeholder="Escolha ou escreva">
            @error($campos['brand']) <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="{{ $ids['model'] }}">Modelo</label>
            <input id="{{ $ids['model'] }}" type="text" wire:model.live.debounce.400ms="{{ $campos['model'] }}" list="{{ $prefixo }}-modelos" autocomplete="off" maxlength="80" placeholder="Escolha ou escreva">
            @error($campos['model']) <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
    </div>
    @else
        @if ($escolhido !== '')
            <p class="aviso sucesso" role="status" data-aparelho-escolhido>Aparelho: <strong>{{ $escolhido }}</strong></p>
        @endif
        <p><button type="button" class="suave" wire:click="typeDevice">{{ $escolhido === '' ? 'Digitar marca e modelo' : 'Corrigir marca e modelo' }}</button></p>
    @endif
    <datalist id="{{ $prefixo }}-marcas">
        @foreach ($picker['brands'] as $marca)
            <option value="{{ $marca }}"></option>
        @endforeach
    </datalist>
    <datalist id="{{ $prefixo }}-modelos">
        @foreach ($picker['models'] as $modelo)
            <option value="{{ $modelo }}"></option>
        @endforeach
    </datalist>
    @if ($picker['storages'] !== [])
        <fieldset class="opcoes-grandes opcoes-linha" data-capacidades>
            <legend>Capacidades deste modelo</legend>
            @foreach ($picker['storages'] as $capacidade)
                <label wire:key="{{ $prefixo }}-c-{{ md5($capacidade) }}"><input type="radio" name="{{ $prefixo }}-capacidade" wire:model.live="{{ $campos['storage'] }}" value="{{ $capacidade }}"> {{ $capacidade }}</label>
            @endforeach
        </fieldset>
    @endif
    @if ($picker['type']->value !== 'audio' && ($mostrarCampos || $escolhido !== ''))
        <p>
            <label for="{{ $ids['storage'] }}">Armazenamento (opcional)</label>
            <input id="{{ $ids['storage'] }}" type="text" wire:model.live.debounce.400ms="{{ $campos['storage'] }}" autocomplete="off" maxlength="20" placeholder="{{ $picker['storages'] !== [] ? 'Outro, se não estiver acima' : 'Ex.: 128 GB' }}">
            @error($campos['storage']) <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
    @endif
</div>
