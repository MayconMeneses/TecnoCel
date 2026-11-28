<div data-warranty>
    @if ($term !== null)
        @php($dia = fn ($d) => $d?->format('d/m/Y H:i') ?? 'não registrada')
        <section class="cartao" aria-labelledby="titulo-garantia">
            <h2 id="titulo-garantia">Garantia</h2>
            @if ($canDownloadTerm)
                <p><a class="botao principal" href="{{ route('ordens.termo', ['order' => $orderPublicId]) }}" target="_blank" rel="noopener" data-termo-conserto><x-icone nome="baixar" />Baixar termo de garantia (PDF)</a></p>
            @endif
            <dl>
                <dt>Conclusão do serviço</dt><dd>{{ $dia($term->completedAt) }}</dd>
                <dt>Aparelho disponível ao cliente</dt><dd>{{ $dia($term->availableAt) }}</dd>
                <dt>Retirada pelo cliente</dt><dd>{{ $dia($term->deliveredAt) }}</dd>
                <dt>Garantia legal</dt>
                @if ($term->state === 'pending_definition')
                    <dd data-legal-pending>Pendente de definição: o prazo legal e o marco inicial aguardam parecer jurídico. O direito do cliente existe mesmo assim.</dd>
                @else
                    <dd data-legal-defined>{{ $term->legalDays }} dias a partir de {{ $term->legalStart?->format('d/m/Y') }}, até {{ $term->legalEndsOn?->format('d/m/Y') }}</dd>
                @endif
                <dt>Garantia contratual adicional</dt>
                <dd>{{ $term->contractualExtraDays }} dias{{ $term->contractualEndsOn !== null ? ', até '.$term->contractualEndsOn->format('d/m/Y') : ', somados à garantia legal' }}</dd>
                <dt>Termo</dt><dd>Versão {{ $term->termsVersion }}</dd>
            </dl>
            @if ($term->termsText !== null)
                <details>
                    <summary>Ver o termo de garantia da entrega</summary>
                    <p class="termo">{{ $term->termsText }}</p>
                </details>
            @endif
            @if ($showItems && $term->items !== [])
                <h3>Cobertura por item</h3>
                <ul>
                    @foreach ($term->items as $item)
                        <li>{{ $item['description'] }}: legal + {{ $item['extraDays'] }} dias{{ $item['endsOn'] !== null ? ', até '.$item['endsOn']->format('d/m/Y') : '' }}</li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</div>
