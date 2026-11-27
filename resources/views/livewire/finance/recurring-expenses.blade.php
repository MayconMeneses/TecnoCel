<section class="cartao" aria-labelledby="titulo-fixas" data-despesas-fixas>
    <h2 id="titulo-fixas">Despesas fixas</h2>
    <p class="dica">Aluguel, internet e outras contas de todo mês. O sistema lança a despesa sozinho no dia do vencimento, com o valor atual. No mês do reajuste anual, ele avisa aqui para você informar o novo valor.</p>
    @if ($fixedFeedback !== '')
        <p class="aviso sucesso" role="status">{{ $fixedFeedback }}</p>
    @endif
    @error('adjust') <p class="erro" role="alert">{{ $message }}</p> @enderror

    @if ($fixed->isEmpty())
        <p class="aviso" role="status">Nenhuma despesa fixa ainda. Cadastre abaixo.</p>
    @else
        <ul class="lancamentos">
            @foreach ($fixed as $f)
                @php($proximo = $f->dueDateIn($now->setTimezone('America/Fortaleza')->startOfMonth()->max($f->firstMonth())))
                <li wire:key="fixa-{{ $f->id }}">
                    <div class="lancamento-linha">
                        <span>{{ $f->description }} <span class="dica">· {{ $f->category->label() }} · vence todo dia {{ $f->due_day }} · reajuste em {{ $months[$f->adjustment_month - 1] }}</span></span>
                        <strong>{{ $f->amount->format() }}</strong>
                    </div>
                    @if ($f->needsAdjustment($now))
                        <p class="estoque-baixo" data-reajuste>Mês do reajuste: informe o novo valor ou o percentual, ou mantenha o valor.</p>
                    @endif
                    <details class="mais-detalhes" wire:ignore.self wire:key="reajuste-{{ $f->id }}" @if ($f->needsAdjustment($now)) open @endif>
                        <summary>Reajustar ou encerrar</summary>
                        <form wire:submit="adjust({{ $f->id }})">
                            <div class="campos-linha">
                                <p>
                                    <label for="novo-{{ $f->id }}">Novo valor (R$)</label>
                                    <input id="novo-{{ $f->id }}" type="text" inputmode="decimal" wire:model="newAmount.{{ $f->id }}" maxlength="14" autocomplete="off">
                                </p>
                                <p>
                                    <label for="pct-{{ $f->id }}">Ou percentual (%)</label>
                                    <input id="pct-{{ $f->id }}" type="text" inputmode="decimal" wire:model="percent.{{ $f->id }}" maxlength="7" autocomplete="off" placeholder="Ex.: 4,5">
                                </p>
                            </div>
                            <p class="dica">Deixe os dois em branco para manter o valor neste ano.</p>
                            <p class="acoes">
                                <button type="submit"><x-icone nome="salvar" />Salvar reajuste</button>
                                <button class="perigo" type="button" wire:click="end({{ $f->id }})" wire:confirm="Encerrar esta despesa fixa? Ela para de ser lançada; o que já foi lançado fica."><x-icone nome="bloquear" />Encerrar</button>
                            </p>
                        </form>
                    </details>
                    <p class="dica">Próximo lançamento: {{ $proximo->format('d/m/Y') }}</p>
                </li>
            @endforeach
        </ul>
    @endif

    <details class="mais-detalhes" wire:ignore.self wire:key="nova-fixa" @if ($fixed->isEmpty()) open @endif>
        <summary>Cadastrar despesa fixa</summary>
        <form wire:submit="create">
            <div class="campos-linha">
                <p>
                    <label for="fixed-category">Categoria da despesa fixa</label>
                    <select id="fixed-category" wire:model="fixedCategory">
                        @foreach ($categories as $c)
                            <option value="{{ $c->value }}">{{ $c->label() }}</option>
                        @endforeach
                    </select>
                    @error('fixedCategory') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="fixed-description">Descrição da despesa fixa</label>
                    <input id="fixed-description" type="text" wire:model="fixedDescription" maxlength="200" autocomplete="off" placeholder="Ex.: aluguel da loja">
                    @error('fixedDescription') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="fixed-amount">Valor por mês (R$)</label>
                    <input id="fixed-amount" type="text" inputmode="decimal" wire:model="fixedAmount" maxlength="14" autocomplete="off" placeholder="0,00">
                    @error('fixedAmount') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="fixed-due">Dia do vencimento</label>
                    <input id="fixed-due" type="text" inputmode="numeric" wire:model="fixedDueDay" maxlength="2" autocomplete="off">
                    @error('fixedDueDay') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="fixed-adjust">Mês do reajuste anual</label>
                    <select id="fixed-adjust" wire:model="fixedAdjustmentMonth">
                        @foreach ($months as $i => $m)
                            <option value="{{ $i + 1 }}">{{ $m }}</option>
                        @endforeach
                    </select>
                    @error('fixedAdjustmentMonth') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            </div>
            <p class="acoes"><button type="submit" class="principal"><x-icone nome="mais" />Cadastrar despesa fixa</button></p>
        </form>
    </details>
</section>
