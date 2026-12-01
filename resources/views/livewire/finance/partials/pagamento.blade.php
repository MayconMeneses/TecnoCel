{{-- D-67: detalhes da forma escolhida (TakesPayment). So mostra a conta; o servidor refaz tudo ao registrar. --}}
@if ($payAllowsCredit)
    {{-- D-72: fiado. O cliente e obrigatorio; o bloco abaixo vale so para o valor pago agora. --}}
    <div class="pagamento-detalhe" data-pagamento-fiado>
        <p><label><input type="checkbox" wire:model.live="payCredit"> Fiado: o cliente paga uma parte agora (ou nada) e o resto fica devendo</label></p>
        @if ($payCredit)
            <div class="campos-linha">
                <p>
                    <label for="{{ $payPrefix }}-paid-now">Pago agora (R$)</label>
                    <input id="{{ $payPrefix }}-paid-now" type="text" inputmode="decimal" maxlength="14" wire:model.live.blur="payPaidNow" placeholder="0,00" autocomplete="off">
                    @error('paidNow') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
                <p>
                    <label for="{{ $payPrefix }}-due-on">Data combinada (opcional)</label>
                    <input id="{{ $payPrefix }}-due-on" type="date" wire:model="payDueOn">
                    @error('dueOn') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </p>
            </div>
            @if ($payCreditRest !== null && $payCreditRest->isPositive())
                <p class="pagamento-total" data-fica-fiado>Fica no fiado: <strong>{{ $payCreditRest->format() }}</strong></p>
            @endif
            @if ($payCreditOwed !== null && $payCreditOwed['total']->isPositive())
                <p class="aviso" role="status" data-ja-deve>Este cliente já deve {{ $payCreditOwed['total']->format() }} no fiado{{ $payCreditOwed['overdue'] ? ', com conta atrasada' : '' }}.</p>
            @endif
            <p class="dica">Escolha o cliente: o fiado fica no nome dele.</p>
        @endif
    </div>
@endif
@php($cartao = in_array($payMethod, [\App\Domain\Finance\Enums\PaymentMethod::CreditCard, \App\Domain\Finance\Enums\PaymentMethod::DebitCard], true))
@if ($cartao)
    <div class="pagamento-detalhe" data-pagamento-cartao>
        @if ($payMachines->isEmpty())
            <p class="dica">Nenhuma maquininha cadastrada: o cartão é registrado sem parcelas nem juros. Quem gerencia a loja cadastra em Pagamentos.</p>
        @else
            <p>
                <label for="{{ $payPrefix }}-machine">Maquininha</label>
                <select id="{{ $payPrefix }}-machine" wire:model.live="payMachine">
                    <option value="">Sem maquininha (registrar só o valor)</option>
                    @foreach ($payMachines as $maq)
                        <option value="{{ $maq->public_id }}">{{ $maq->nickname }}</option>
                    @endforeach
                </select>
                @error('cardMachine') <span class="erro" role="alert">{{ $message }}</span> @enderror
            </p>
            @if ($payAmount === null && $payMachine !== '')
                <p class="dica">Preencha o valor para ver as parcelas.</p>
            @elseif ($payMethod === \App\Domain\Finance\Enums\PaymentMethod::CreditCard && $payMachine !== '')
                <fieldset class="opcoes-grandes opcoes-linha">
                    <legend>Quem paga o juros</legend>
                    <label><input type="radio" name="{{ $payPrefix }}-payer" wire:model.live="payPayer" value="customer"> Cliente (acréscimo no total)</label>
                    <label><input type="radio" name="{{ $payPrefix }}-payer" wire:model.live="payPayer" value="store"> Loja (cliente paga o preço)</label>
                </fieldset>
                <fieldset class="opcoes-grandes parcelas" data-parcelas>
                    <legend>Parcelas</legend>
                    @foreach ($payPlans as $plano)
                        <label><input type="radio" name="{{ $payPrefix }}-installments" wire:model.live="payInstallments" value="{{ $plano->installments }}">
                            <span class="parcela-texto"><strong>{{ $plano->installments }}x</strong> <span>{{ $plano->label() }}</span> <small>total {{ $plano->total->format() }}</small></span></label>
                    @endforeach
                    @error('installments') <span class="erro" role="alert">{{ $message }}</span> @enderror
                </fieldset>
            @elseif ($payMachine !== '' && $payPlans === [])
                <p class="erro" role="alert">Esta maquininha não está cadastrada para débito.</p>
            @endif
            @if ($payPlan !== null)
                <p class="pagamento-total" data-passar-maquininha>Passe na maquininha: <strong>{{ $payPlan->total->format() }}</strong>
                    @if ($payPlan->installments > 1) em {{ $payPlan->installments }}x @endif
                </p>
                @if ($payShowFee)
                    <p class="dica" data-taxa-loja>Taxa estimada: {{ $payPlan->fee->format() }} · a loja recebe {{ $payPlan->net->format() }}.</p>
                @endif
            @endif
        @endif
    </div>
@elseif ($payMethod === \App\Domain\Finance\Enums\PaymentMethod::Pix)
    <div class="pagamento-detalhe pix-pagamento" data-pagamento-pix>
        @if ($payAmount === null)
            <p class="dica">Preencha o valor para gerar o QR do Pix.</p>
        @elseif ($payPix === null)
            <p class="dica">O Pix da loja não está cadastrado. Quem gerencia a loja cadastra em Pagamentos.</p>
        @else
            <img src="{{ $payPix['qr'] }}" alt="QR Code do Pix de {{ $payPix['copyPaste'] !== null ? $payAmount->format() : 'pagamento da loja' }}" width="220" height="220">
            @if ($payPix['copyPaste'] !== null)
                <p class="pagamento-total">Pix de <strong>{{ $payAmount->format() }}</strong> para {{ $payPix['name'] }}</p>
                <p>
                    <label for="{{ $payPrefix }}-pix-code">Pix copia e cola</label>
                    <input id="{{ $payPrefix }}-pix-code" type="text" readonly value="{{ $payPix['copyPaste'] }}" data-pix-copia>
                </p>
            @else
                <p class="dica">QR fixo da loja: o cliente digita o valor de {{ $payAmount->format() }} no aplicativo do banco.</p>
            @endif
        @endif
    </div>
@elseif ($payMethod === \App\Domain\Finance\Enums\PaymentMethod::Cash)
    <div class="pagamento-detalhe" data-pagamento-dinheiro>
        <p>
            <label for="{{ $payPrefix }}-tendered">Valor que o cliente entregou (R$)</label>
            <input id="{{ $payPrefix }}-tendered" type="text" inputmode="decimal" maxlength="14" wire:model.live.blur="payTendered" placeholder="opcional" autocomplete="off">
            @error('cashTendered') <span class="erro" role="alert">{{ $message }}</span> @enderror
        </p>
        @if ($payChange !== null)
            <p class="pagamento-total" data-troco>Troco: <strong>{{ $payChange->format() }}</strong></p>
        @endif
    </div>
@endif
