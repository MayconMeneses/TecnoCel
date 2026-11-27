<section class="cartao" aria-labelledby="titulo-preferencias" data-consents>
    <h2 id="titulo-preferencias">Preferências de comunicação</h2>
    @if ($feedback !== '')
        <p class="aviso sucesso" role="status">{{ $feedback }}</p>
    @endif
    @error('consent') <p class="erro" role="alert">{{ $message }}</p> @enderror
    @if ($customer->whatsapp_phone === null)
        <p>Sem WhatsApp cadastrado: nenhuma mensagem é enviada a este cliente.</p>
    @endif
    <ul>
        @foreach ($purposes as $p)
            <li data-purpose="{{ $p['purpose']->value }}">
                <strong>{{ $p['purpose']->label() }}:</strong>
                {{ $p['current']?->status === 'granted' ? 'autorizado' : ($p['current'] === null ? 'sem registro (não envia)' : 'revogado (não envia)') }}
                @if ($canManage)
                    @if ($p['current']?->status !== 'granted' && $customer->whatsapp_phone !== null)
                        <button type="button" wire:click="record('{{ $p['purpose']->value }}', 'granted')" wire:loading.attr="disabled"><x-icone nome="check" />Registrar autorização</button>
                    @endif
                    @if ($p['current']?->status === 'granted')
                        <button class="perigo" type="button" wire:click="record('{{ $p['purpose']->value }}', 'revoked')" wire:loading.attr="disabled" wire:confirm="Revogar esta autorização? As mensagens dessa finalidade param."><x-icone nome="bloquear" />Revogar</button>
                    @endif
                @endif
            </li>
        @endforeach
    </ul>
    @if ($canManage && $customer->whatsapp_phone !== null)
        <p>
            <label for="consent-source">Como o cliente informou</label>
            <select id="consent-source" wire:model="source">
                <option value="counter">No balcão</option>
                <option value="signed_form">Formulário assinado</option>
            </select>
        </p>
        <p class="termo" data-consent-text>Texto mostrado ao cliente (versão {{ $consentVersion }}): {{ $consentText }}</p>
    @endif
    @if ($history->isNotEmpty())
        <details>
            <summary>Histórico</summary>
            <ul>
                @foreach ($history as $h)
                    <li wire:key="consent-{{ $h->id }}">{{ $h->occurred_at->timezone('America/Fortaleza')->format('d/m/Y H:i') }}: {{ $h->purpose->label() }}, {{ $h->status === 'granted' ? 'autorizado' : 'revogado' }} ({{ $h->source->label() }}{{ $h->recordedBy !== null ? ', por '.$h->recordedBy->name : '' }})</li>
                @endforeach
            </ul>
        </details>
    @endif
</section>
