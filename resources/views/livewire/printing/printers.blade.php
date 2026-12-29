<div>
    <x-titulo icone="imprimir" sub="Cupom de 58 mm no balcão. A impressão comum em folha A4 continua igual.">Impressora de cupom</x-titulo>
    @if ($printerMessage !== '') <p class="aviso sucesso" role="status">{{ $printerMessage }}</p> @endif
    <section class="cartao" aria-labelledby="titulo-impressoras">
        <h2 id="titulo-impressoras">Impressoras da loja</h2>
        @if ($devices->isEmpty()) <p class="aviso" role="status">Nenhuma impressora. Cadastre abaixo a do balcão.</p> @endif
        <ul class="lista">
            @foreach ($devices as $d)
                <li wire:key="imp-{{ $d->public_id }}" data-impressora="{{ $d->public_id }}">
                    <strong>{{ $d->name }}</strong> <span class="dica">{{ $connections[$d->connection] }} · {{ $d->last_seen_at === null ? 'ainda não usada' : 'vista '.$d->last_seen_at->diffForHumans() }}</span>
                    <p class="acoes">
                        <button type="button" data-termica-ligar="{{ $d->public_id }}" data-termica-ligacao="{{ $d->connection }}" data-termica-nome="{{ $d->name }}"><x-icone nome="imprimir" />Ligar neste computador</button>
                        <button type="button" class="suave" wire:click="test('{{ $d->public_id }}')">Imprimir teste</button>
                        <button type="button" class="suave" wire:click="edit('{{ $d->public_id }}')"><x-icone nome="lapis" />Editar</button>
                    </p>
                </li>
            @endforeach
        </ul>
        <p class="dica">Use Chrome ou Edge no computador, ou Chrome no Android. O iPhone vende normalmente, e o cupom sai no computador do balcão, que precisa ficar com o sistema aberto.</p>
    </section>
    <section class="cartao" aria-labelledby="titulo-form-impressora">
        <h2 id="titulo-form-impressora">{{ $editing ? 'Editar impressora' : 'Nova impressora' }}</h2>
        <form wire:submit="save">
            <div class="campos-linha">
                <p><label for="imp-nome">Nome</label><input id="imp-nome" type="text" wire:model="name" maxlength="60" autocomplete="off">@error('name') <span class="erro" role="alert">{{ $message }}</span> @enderror</p>
                <p><label for="imp-ligacao">Ligação</label><select id="imp-ligacao" wire:model="connection">@foreach ($connections as $v => $r) <option value="{{ $v }}">{{ $r }}</option> @endforeach</select>@error('connection') <span class="erro" role="alert">{{ $message }}</span> @enderror</p>
                <p><label for="imp-letras">Letras</label><select id="imp-letras" wire:model="charset">@foreach ($charsets as $v => $r) <option value="{{ $v }}">{{ $r }}</option> @endforeach</select>@error('charset') <span class="erro" role="alert">{{ $message }}</span> @enderror</p>
            </div>
            <p><label><input type="checkbox" wire:model="autoOrders"> Imprimir o cupom do cliente ao abrir uma ordem de serviço</label></p>
            <p><label><input type="checkbox" wire:model="autoSales"> Imprimir o comprovante das vendas</label></p>
            <p><label><input type="checkbox" wire:model="nativeQr"> A impressora desenha o QR sozinha (mais rápido; confira no teste)</label></p>
            <p><label><input type="checkbox" wire:model="opensDrawer"> Abrir a gaveta de dinheiro ao imprimir</label></p>
            <button type="submit" class="principal"><x-icone nome="salvar" />Salvar impressora</button>
        </form>
    </section>
    @if ($jobs->isNotEmpty())
        <section class="cartao" aria-labelledby="titulo-fila" wire:poll.5s>
            <h2 id="titulo-fila">Últimos cupons</h2>
            <ul class="lancamentos">
                @foreach ($jobs as $j)
                    <li wire:key="cupom-{{ $j->public_id }}" data-cupom="{{ $j->status }}">{{ ['receipt' => 'Comprovante', 'service_order' => 'Ordem de serviço', 'test' => 'Teste'][$j->kind] }} · {{ $j->created_at->timezone(\App\Domain\ServiceOrders\DeliverySlot::FUSO)->format('d/m H:i') }}
                        · {{ ['pending' => 'na fila', 'printing' => 'imprimindo', 'printed' => 'impresso', 'failed' => 'não saiu', 'expired' => 'venceu'][$j->status] }} @if ($j->error) <span class="dica">{{ $j->error }}</span> @endif</li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
