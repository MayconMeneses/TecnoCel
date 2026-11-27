<div>
    <x-titulo icone="ordens">Orçamento da ordem {{ $order->protocol() }}</x-titulo>
    <p>Status da ordem: <strong>{{ $order->status->label() }}</strong> · <a href="{{ route('ordens.show', ['order' => $order->public_id]) }}">Voltar à ordem</a></p>
    @if (session('status'))
        <p class="aviso" role="status">{{ session('status') }}</p>
    @endif
    @if (session('decision_status'))
        <p class="aviso" role="status">{{ session('decision_status') }}</p>
    @endif
    @error('quote') <p class="erro" role="alert">{{ $message }}</p> @enderror

    @if ($draftId !== null && $canDraft)
        <section class="cartao" aria-labelledby="titulo-rascunho">
            <h2 id="titulo-rascunho">Rascunho</h2>
            <form wire:submit="save">
                @foreach ($items as $i => $item)
                    <fieldset wire:key="item-{{ $i }}">
                        <legend>Item {{ $i + 1 }}</legend>
                        <p>
                            <label for="kind-{{ $i }}">Tipo</label>
                            <select id="kind-{{ $i }}" wire:model="items.{{ $i }}.kind">
                                <option value="service">Serviço</option>
                                <option value="part">Peça</option>
                            </select>
                            @error("items.$i.kind") <span class="erro" role="alert">{{ $message }}</span> @enderror
                        </p>
                        <p>
                            <label for="description-{{ $i }}">Descrição</label>
                            <input id="description-{{ $i }}" type="text" wire:model="items.{{ $i }}.description" maxlength="200" autocomplete="off">
                            @error("items.$i.description") <span class="erro" role="alert">{{ $message }}</span> @enderror
                        </p>
                        <p>
                            <label for="quantity-{{ $i }}">Quantidade</label>
                            <input id="quantity-{{ $i }}" type="text" inputmode="numeric" wire:model="items.{{ $i }}.quantity" maxlength="4" autocomplete="off">
                            @error("items.$i.quantity") <span class="erro" role="alert">{{ $message }}</span> @enderror
                        </p>
                        <p>
                            <label for="unit-price-{{ $i }}">Preço unitário (R$)</label>
                            <input id="unit-price-{{ $i }}" type="text" inputmode="decimal" wire:model="items.{{ $i }}.unitPrice" maxlength="14" autocomplete="off">
                            @error("items.$i.unitPrice") <span class="erro" role="alert">{{ $message }}</span> @enderror
                        </p>
                        <button class="perigo" type="button" wire:click="removeItem({{ $i }})"><x-icone nome="lixeira" />Remover item {{ $i + 1 }}</button>
                    </fieldset>
                @endforeach
                @error('items') <p class="erro" role="alert">{{ $message }}</p> @enderror
                <p><button type="button" wire:click="addItem"><x-icone nome="mais" />Adicionar item</button></p>
                <p>
                    <label for="discountMode">Desconto</label>
                    <select id="discountMode" wire:model.live="discountMode">
                        <option value="none">Sem desconto</option>
                        <option value="fixed">Valor fixo (R$)</option>
                        <option value="percent">Percentual (%)</option>
                    </select>
                </p>
                @if ($discountMode !== 'none')
                    <p>
                        <label for="discountValue">{{ $discountMode === 'fixed' ? 'Valor do desconto (R$)' : 'Percentual do desconto (%)' }}</label>
                        <input id="discountValue" type="text" inputmode="decimal" wire:model="discountValue" maxlength="14" autocomplete="off">
                        @error('discountValue') <span class="erro" role="alert">{{ $message }}</span> @enderror
                    </p>
                @endif
                <p>
                    <label for="notes">Observação (opcional)</label>
                    <textarea id="notes" wire:model="notes" rows="2" maxlength="1000"></textarea>
                    @error('notes') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                @if ($preview !== null)
                    <p data-quote-totals>Subtotal {{ $preview->subtotal->format() }} · Desconto {{ $preview->discount->format() }} · <strong>Total {{ $preview->total->format() }}</strong></p>
                @endif
                <div class="acoes">
                    <button type="submit"><x-icone nome="salvar" />Salvar rascunho</button>
                    @if ($canSend)
                        <button type="button" class="principal" wire:click="send"><x-icone nome="enviar" />Enviar orçamento</button>
                    @endif
                </div>
            </form>
        </section>
    @elseif (! $hasOpen && $canDraft && $order->status === \App\Domain\ServiceOrders\Enums\ServiceOrderStatus::InDiagnosis)
        <p><button type="button" class="principal" wire:click="createDraft"><x-icone nome="mais" />Criar rascunho de orçamento</button></p>
    @endif

    <section class="cartao" aria-labelledby="titulo-versoes">
        <h2 id="titulo-versoes">Versões</h2>
        @forelse ($versions as $v)
            <article wire:key="versao-{{ $v->id }}">
                <h3>Versão {{ $v->number }} · {{ $v->status->label() }}</h3>
                <p>Total {{ $v->total_amount->format() }} (subtotal {{ $v->subtotal_amount->format() }}, desconto {{ $v->discount_amount->format() }})
                    @if ($v->sent_at !== null) · enviado em {{ $v->sent_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }}@if ($v->sentBy !== null) por {{ $v->sentBy->name }}@endif @endif</p>
                <ul>
                    @foreach ($v->items as $it)
                        <li>{{ $it->kind->label() }}: {{ $it->description }} · {{ $it->quantity }} × {{ $it->unit_price->format() }} = {{ $it->line_total->format() }}</li>
                    @endforeach
                </ul>
                @if ($v->notes !== null) <p>Observação: {{ $v->notes }}</p> @endif
                @if ($v->status === \App\Domain\Quotes\Enums\QuoteStatus::Sent && $canRevise)
                    <button type="button" wire:click="revise({{ $v->id }})"><x-icone nome="lapis" />Revisar orçamento</button>
                @endif
                @if ($v->status === \App\Domain\Quotes\Enums\QuoteStatus::Sent && $canDecide)
                    <livewire:quotes.decision :order-id="$order->id" :version-id="$v->id" wire:key="decisao-{{ $v->id }}" />
                @endif
                @if ($v->decided_at !== null)
                    <p data-quote-decision-record>{{ $v->status->label() }} em {{ $v->decided_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }}@if ($v->decidedBy !== null) · registrado por {{ $v->decidedBy->name }}@endif @if ($v->approved_by_name !== null) · aprovado por {{ $v->approved_by_name }} ({{ \App\Domain\Quotes\Enums\QuoteDecisionChannel::from($v->decision_channel)->label() }})@endif</p>
                @endif
            </article>
        @empty
            <p>Nenhuma versão de orçamento ainda.</p>
        @endforelse
    </section>
</div>
