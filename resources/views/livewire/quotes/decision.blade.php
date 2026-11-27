<div class="decisao" data-quote-decision>
    @error('quote') <p class="erro" role="alert">{{ $message }}</p> @enderror
    <form wire:submit="approve">
        <p>
            <label for="channel-{{ $versionId }}">Canal da aprovação</label>
            <select id="channel-{{ $versionId }}" wire:model="channel">
                <option value="">Escolha o canal</option>
                @foreach ($channels as $c)
                    <option value="{{ $c->value }}">{{ $c->label() }}</option>
                @endforeach
            </select>
            @error('channel') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="approver-{{ $versionId }}">Quem aprovou (nome do cliente)</label>
            <input id="approver-{{ $versionId }}" type="text" wire:model="approvedByName" maxlength="120" autocomplete="off">
            @error('approvedByName') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <p>
            <label for="part-{{ $versionId }}">Situação da peça</label>
            <select id="part-{{ $versionId }}" wire:model="part">
                <option value="">Escolha a situação da peça</option>
                @foreach ($parts as $p)
                    <option value="{{ $p->value }}">{{ $p->label() }}</option>
                @endforeach
            </select>
            @error('part') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        <div class="acoes">
            <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="approve,refuse">Aprovar orçamento</button>
            <button class="perigo" type="button" wire:click="refuse" wire:confirm="Recusar este orçamento? A ordem segue para retirada sem conserto." wire:loading.attr="disabled" wire:target="approve,refuse"><x-icone nome="bloquear" />Recusar orçamento</button>
        </div>
    </form>
</div>