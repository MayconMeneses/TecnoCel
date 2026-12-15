{{-- D-72: aba Fiado. Quem deve, quanto e o que comprou ou fez; pesquisa pelo nome; receber e abater. --}}
<div>
    <x-titulo icone="fiado" sub="Quem está devendo, quanto e o que comprou ou consertou. Atrasado é quem passou da data combinada.">Fiado</x-titulo>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif

    <section class="cartao" aria-labelledby="titulo-fiado-lista">
        <h2 id="titulo-fiado-lista">Quem deve</h2>
        <p>
            <label for="fiado-busca">Pesquisar pelo nome</label>
            <input id="fiado-busca" type="search" wire:model.live.debounce.300ms="search" autocomplete="off" maxlength="80" placeholder="Nome do cliente">
        </p>
        <div class="campos-linha" data-fiado-filtros>
            <p>
                <label for="fiado-situacao">Situação</label>
                <select id="fiado-situacao" wire:model.live="status">
                    <option value="abertos">Em aberto</option>
                    <option value="pagos">Pagos</option>
                    <option value="todos">Todos</option>
                </select>
            </p>
            <p>
                <label for="fiado-de">De</label>
                <input id="fiado-de" type="date" wire:model.live="from">
            </p>
            <p>
                <label for="fiado-ate">Até</label>
                <input id="fiado-ate" type="date" wire:model.live="to">
            </p>
        </div>
        @if ($customer !== '')
            <p class="dica">Mostrando só o cliente do aviso. <button type="button" class="suave" wire:click="showAll">Ver todos</button></p>
        @endif

        @forelse ($groups as $itens)
            @php($total = collect($itens)->reduce(fn ($s, $i) => $s->add($i['balance']), \App\Support\Money\Money::zero()))
            <article class="fiado-cliente" data-fiado-cliente="{{ $itens[0]['customerId'] }}">
                <header class="lancamento-linha">
                    <h3><a href="{{ route('clientes.show', ['customer' => $itens[0]['customerId']]) }}">{{ $itens[0]['customer'] }}</a></h3>
                    @if ($total->isPositive())
                        <strong data-fiado-total>{{ $total->format() }}</strong>
                    @else
                        <span class="selo-quitado" data-fiado-total>Quitado</span>
                    @endif
                </header>
                @if ($itens[0]['address'])
                    <p class="dica" data-fiado-endereco>Endereço: {{ $itens[0]['address'] }}</p>
                @endif
                <ul class="lancamentos">
                    @foreach ($itens as $i)
                        <li wire:key="fiado-{{ $i['key'] }}" @if ($i['overdue']) data-tom="erro" @endif>
                            <div class="lancamento-linha">
                                <span>{{ $i['what'] }} <span class="dica">· desde {{ $i['openedAt']->format('d/m/Y') }} ({{ $i['days'] }} dias)@if ($i['dueOn']) · combinado para {{ $i['dueOn']->format('d/m/Y') }}@endif</span>
                                    @if ($i['overdue']) <span class="selo-atraso" data-fiado-atrasado>Atrasado</span> @endif
                                    @if ($i['paid']) <span class="dica" data-fiado-pago>· pago{{ $i['closedAt'] ? ' em '.$i['closedAt']->format('d/m/Y') : '' }} · valor {{ $i['amount']->format() }}</span> @endif</span>
                                <strong>{{ $i['paid'] ? $i['amount']->format() : $i['balance']->format() }}</strong>
                            </div>
                            <details class="fiado-historico" data-fiado-historico wire:ignore.self wire:key="historico-{{ $i['key'] }}">
                                <summary>Ver histórico</summary>
                                <ol>
                                    @foreach ($i['timeline'] as $n => $e)
                                        <li wire:key="evento-{{ $i['key'] }}-{{ $n }}" data-evento="{{ $e['kind'] }}">
                                            <div class="lancamento-linha">
                                                <span><time datetime="{{ $e['date']->toIso8601String() }}">{{ $e['date']->format('d/m/Y H:i') }}</time> · {{ $e['label'] }}</span>
                                                @if ($e['amount'] !== null) <strong>{{ $e['amount']->format() }}</strong> @endif
                                            </div>
                                            @if ($canRefund && isset($e['receiptId']))
                                                @include('livewire.credit.estornar', ['recebimento' => $e['receiptId']])
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            </details>
                            @if ($i['paid'])
                            @elseif ($i['kind'] === 'os')
                                <p><a class="botao suave" href="{{ route('ordens.show', ['order' => $i['orderId']]) }}">Receber na ordem de serviço</a></p>
                            @elseif ($receiving === $i['debtId'])
                                <form wire:submit="receive" class="fiado-receber" data-fiado-receber>
                                    <p>
                                        <label for="fiado-valor">Valor recebido (R$)</label>
                                        <input id="fiado-valor" type="text" inputmode="decimal" maxlength="14" wire:model.blur="amount" placeholder="{{ str_replace('.', ',', $i['balance']->toDecimalString()) }}" autocomplete="off">
                                        @error('amount') <span class="erro" role="alert">{{ $message }}</span> @enderror
                                    </p>
                                    <fieldset class="opcoes-grandes opcoes-linha">
                                        <legend>Forma de pagamento</legend>
                                        @foreach ($methods as $m)
                                            <label><input type="radio" name="fiado-method" wire:model.live="method" value="{{ $m->value }}"> {{ $m->label() }}</label>
                                        @endforeach
                                        @error('method') <span class="erro" role="alert">{{ $message }}</span> @enderror
                                    </fieldset>
                                    @include('livewire.finance.partials.pagamento')
                                    <p class="acoes">
                                        <button type="submit" class="principal" wire:loading.attr="disabled" wire:target="receive"><x-icone nome="check" />Registrar recebimento</button>
                                        <button type="button" class="suave" wire:click="cancel">Cancelar</button>
                                    </p>
                                </form>
                            @elseif ($writingOff === $i['debtId'])
                                <form wire:submit="writeOff" class="fiado-receber" data-fiado-abater>
                                    <p>
                                        <label for="fiado-abater-valor">Valor a abater (R$)</label>
                                        <input id="fiado-abater-valor" type="text" inputmode="decimal" maxlength="14" wire:model="writeoffAmount" autocomplete="off">
                                        @error('writeoffAmount') <span class="erro" role="alert">{{ $message }}</span> @enderror
                                    </p>
                                    <p>
                                        <label for="fiado-abater-motivo">Motivo</label>
                                        <input id="fiado-abater-motivo" type="text" maxlength="300" wire:model="writeoffReason" autocomplete="off">
                                        @error('writeoffReason') <span class="erro" role="alert">{{ $message }}</span> @enderror
                                    </p>
                                    <p class="acoes">
                                        <button type="submit" class="perigo" wire:loading.attr="disabled" wire:target="writeOff"><x-icone nome="bloquear" />Abater do fiado</button>
                                        <button type="button" class="suave" wire:click="cancel">Cancelar</button>
                                    </p>
                                </form>
                            @else
                                <p class="acoes">
                                    <button type="button" class="suave" wire:click="startReceive('{{ $i['debtId'] }}')"><x-icone nome="check" />Receber</button>
                                    @if ($canWriteOff)
                                        <button type="button" class="suave" wire:click="startWriteOff('{{ $i['debtId'] }}')">Abater</button>
                                    @endif
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </article>
        @empty
            <p class="vazio">{{ $search === '' ? 'Nada no fiado com esses filtros.' : ($status === 'abertos' && $from === '' && $to === '' ? 'Ninguém com esse nome está devendo.' : 'Ninguém com esse nome nesses filtros.') }}</p>
        @endforelse
    </section>
</div>
