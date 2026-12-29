{{-- D-116: o item que a loja ja tem, mesmo zerado, aparece aqui para repor em vez de cadastrar de novo. --}}
@if ($known->isNotEmpty())
    <div class="ja-cadastrado" role="{{ $askSame ? 'alert' : 'status' }}" data-ja-cadastrado>
        <p><strong>{{ $askSame ? 'Já existe um produto com este nome. É o mesmo?' : 'É um destes produtos?' }}</strong></p>
        <p class="dica">Se for, toque nele para repor o estoque. Não precisa cadastrar de novo.</p>
        <ul class="lista-sugestoes" aria-label="Produtos já cadastrados">
            @foreach ($known as $i)
                <li wire:key="conhecido-{{ $i->public_id }}">
                    <a href="{{ route('estoque.show', ['item' => $i->public_id]) }}#titulo-entrada">{{ $i->name }} · {{ $i->balance() === 0 ? 'estoque zerado' : $i->balance().' em estoque' }}{{ $i->barcode ? ' · código '.$i->barcode : '' }}{{ $i->archived_at !== null ? ' · arquivado' : '' }}</a>
                </li>
            @endforeach
        </ul>
        @if ($askSame)
            <p class="acoes"><button type="button" class="suave" wire:click="save(true)" wire:loading.attr="disabled" wire:target="save">Não, cadastrar como outro produto</button></p>
        @endif
    </div>
@endif
