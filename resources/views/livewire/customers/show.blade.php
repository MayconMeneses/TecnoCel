<div>
    <x-titulo icone="clientes">{{ $customer->name }}</x-titulo>
    @if ($customer->anonymized_at)
        <p class="aviso" role="status">Cliente excluído em {{ $customer->anonymized_at->timezone('America/Fortaleza')->format('d/m/Y') }}: os dados pessoais foram apagados; as ordens de serviço ficam guardadas.</p>
    @endif
    @if ($duplicates->isNotEmpty())
        <div class="aviso" role="status">
            <p>Possível cliente repetido: outro cadastro tem o mesmo telefone.</p>
            <ul>
                @foreach ($duplicates as $d)
                    <li wire:key="dup-{{ $d->id }}"><a href="{{ route('clientes.show', ['customer' => $d->public_id]) }}">{{ $d->name }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    <section class="cartao">
        <h2>Contato</h2>
        <p>Telefone: {{ $customer->phone }}</p>
        <p>WhatsApp: {{ $customer->whatsapp_phone ?? 'não informado' }}</p>
        <p data-endereco>Endereço: {{ $customer->address ?? 'não informado' }}</p>
        <p>Cadastrado em {{ $customer->created_at->timezone('America/Fortaleza')->format('d/m/Y') }}</p>
    </section>
    <section class="cartao">
        <h2>Observações</h2>
        <p>{{ $customer->notes ?? 'Nenhuma observação.' }}</p>
    </section>
    <livewire:customers.consents :customer-id="$customer->id" :key="'preferencias-'.$customer->id" />
    <section class="cartao">
        <h2>Histórico de ordens de serviço</h2>
        @if (! $canSeeOrders)
            <p>Você não tem acesso às ordens de serviço.</p>
        @elseif ($orders->isEmpty())
            <p>Nenhuma ordem de serviço ainda.</p>
        @else
            <ul class="lista">
                @foreach ($orders as $o)
                    <li wire:key="os-{{ $o->id }}">
                        <a href="{{ route('ordens.show', ['order' => $o->public_id]) }}">{{ $o->protocol() }}</a>
                        · {{ $o->device_brand }} {{ $o->device_model }} · {{ $o->status->label() }}
                        · {{ $o->received_at->timezone('America/Fortaleza')->format('d/m/Y') }}
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($canOpenOrder)
            <p><a class="botao principal" href="{{ route('ordens.abrir', ['customer' => $customer->public_id]) }}"><x-icone nome="mais" />Abrir ordem de serviço</a></p>
        @endif
    </section>
    @if ($canDelete)
        <livewire:customers.delete :customer-id="$customer->id" :customer-public-id="$customer->public_id" :key="'excluir-'.$customer->id" />
    @endif
    <div class="acoes">
        @if ($canManage)
            <a class="botao principal" href="{{ route('clientes.editar', ['customer' => $customer->public_id]) }}"><x-icone nome="lapis" />Editar cliente</a>
        @endif
        <a class="botao" href="{{ route('clientes.index') }}">Voltar à lista</a>
    </div>
</div>
