<div data-logo-inicial>
    <x-titulo icone="loja">Logo da sua loja</x-titulo>
    <p class="dica">Coloque a logo da sua loja agora. Ela aparece no topo do sistema e no termo de garantia, no cabeçalho e como marca d'água ocupando a folha. Você pode trocar quando quiser em "Dados da loja".</p>

    <div class="logo-inicial">
        <livewire:settings.store-logo-form voltar="loja.primeira-logo" />

        <section class="cartao" aria-labelledby="titulo-previa-termo" data-previa-termo>
            <h2 id="titulo-previa-termo">Como fica no termo de garantia</h2>
            <div class="previa-folha" role="img" aria-label="Prévia do termo de garantia com {{ $temLogo ? 'a logo da loja' : 'a logo do sistema' }} no cabeçalho e como marca d'água">
                @if ($marcaDagua)
                    <img class="previa-marca" src="{{ $marcaDagua['uri'] }}" alt="" data-previa-marca>
                @endif
                <div class="previa-cabeca">
                    <span class="previa-linhas" aria-hidden="true"><i></i><i></i><i></i></span>
                    @if ($logoDoTermo)
                        <img class="previa-logo" src="{{ $logoDoTermo }}" alt="" data-previa-logo>
                    @endif
                </div>
                <span class="previa-linhas previa-corpo" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span>
            </div>
            @unless ($temLogo)
                <p class="dica">Sem logo da loja, o termo sai com a logo do sistema.</p>
            @endunless
        </section>
    </div>

    <p class="acoes">
        <button type="button" @class(['principal' => $temLogo]) wire:click="continuar" data-logo-inicial-continuar>{{ $temLogo ? 'Continuar' : 'Agora não' }}</button>
    </p>
</div>
