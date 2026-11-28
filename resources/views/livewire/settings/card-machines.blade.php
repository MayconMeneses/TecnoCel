{{-- D-67: maquininhas da loja com as taxas. As taxas nao se atualizam sozinhas: copie do app da maquininha. --}}
<section class="cartao" aria-labelledby="titulo-maquininhas" data-maquininhas>
    <h2 id="titulo-maquininhas">Maquininhas de cartão</h2>
    <p class="dica">Copie as taxas do app da sua maquininha (no app da Ton, por exemplo, em "Taxas"). Elas dependem do seu plano e mudam sem aviso: quando a empresa mudar, atualize aqui. O sistema avisa para conferir a cada 30 dias.</p>
    @if ($machineMessage !== '')
        <p class="aviso sucesso" role="status">{{ $machineMessage }}</p>
    @endif
    @if ($machines->isEmpty() && ! $formOpen)
        <p class="aviso" role="status">Nenhuma maquininha cadastrada. Sem ela, a venda no cartão não mostra as parcelas com juros.</p>
    @endif
    <ul class="lista">
        @foreach ($machines as $m)
            <li class="cartao" wire:key="maq-{{ $m->public_id }}" data-maquininha="{{ $m->nickname }}">
                <h3>{{ $m->nickname }} @unless ($m->active)<span class="etiqueta" data-tom="espera">Desativada</span>@endunless</h3>
                <p class="dica">{{ $m->provider }}{{ $m->model ? ' · '.$m->model : '' }} · débito {{ $m->debit_rate_bp === null ? 'não aceita' : \App\Domain\Finance\Card\RateText::format($m->debit_rate_bp).'%' }} · crédito até {{ max(array_keys($m->creditOptions()) ?: [1]) }}x</p>
                @if ($m->needsReview())
                    <p class="aviso" role="status" data-revisar>As taxas foram conferidas em {{ $m->rates_reviewed_at->timezone('America/Fortaleza')->format('d/m/Y') }}. Confira no app da maquininha e salve de novo.</p>
                @endif
                <button type="button" wire:click="edit('{{ $m->public_id }}')"><x-icone nome="lapis" />Editar taxas</button>
            </li>
        @endforeach
    </ul>
    @if ($formOpen)
        <form wire:submit="save" class="cartao" data-form-maquininha>
            <h3>{{ $editing ? 'Editar maquininha' : 'Nova maquininha' }}</h3>
            <div class="campos-linha">
                <p>
                    <label for="maq-nickname">Nome da maquininha</label>
                    <input id="maq-nickname" type="text" wire:model="nickname" maxlength="60" placeholder="Ex.: Ton do balcão">
                    @error('nickname') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="maq-provider">Empresa</label>
                    <input id="maq-provider" type="text" wire:model="provider" maxlength="60" placeholder="Ex.: Ton, Stone, PagBank">
                    @error('provider') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="maq-model">Modelo (opcional)</label>
                    <input id="maq-model" type="text" wire:model="model" maxlength="60" placeholder="Ex.: T2">
                    @error('model') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="maq-debit">Taxa do débito (%, vazio se não aceita)</label>
                    <input id="maq-debit" type="text" inputmode="decimal" wire:model="debit" maxlength="6" placeholder="1,99">
                    @error('debit') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            </div>
            <fieldset>
                <legend>Taxa do crédito por parcela (%, vazio se não oferece)</legend>
                <div class="taxas-parcelas">
                    @for ($n = 1; $n <= 12; $n++)
                        <p>
                            <label for="maq-credit-{{ $n }}">{{ $n }}x</label>
                            <input id="maq-credit-{{ $n }}" type="text" inputmode="decimal" wire:model="credit.{{ $n }}" maxlength="6" placeholder="0,00">
                            @error('credit.'.$n) <span class="erro" role="alert">{{ $message }}</span> @enderror
                        </p>
                    @endfor
                </div>
            </fieldset>
            <label class="caixa-grande"><input type="checkbox" wire:model="active"> Maquininha em uso</label>
            <p class="acoes">
                <button type="submit" class="principal"><x-icone nome="salvar" />Salvar maquininha</button>
                <button type="button" class="fantasma" wire:click="cancel">Cancelar</button>
            </p>
        </form>
    @else
        <p><button type="button" class="principal" wire:click="create"><x-icone nome="mais" />Cadastrar maquininha</button></p>
    @endif
</section>
