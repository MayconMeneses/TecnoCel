{{-- D-70: senha de desbloqueio (so tecnico da OS e administrador; cada visualizacao fica na auditoria). --}}
<div data-unlock-secret>
    @if ($show)
        <section class="cartao" aria-labelledby="titulo-desbloqueio">
            <h2 id="titulo-desbloqueio">Senha de desbloqueio</h2>
            @if ($secret !== null)
                <p class="senha-desbloqueio" data-senha-vista><strong>{{ $secret }}</strong></p>
                <p class="dica">Fica registrado que você viu a senha. Ela some da tela no próximo toque e é apagada no fim da garantia do conserto.</p>
            @else
                <p class="dica">O cliente informou a senha ou o padrão. Ela está guardada protegida e é apagada no fim da garantia do conserto.</p>
                @if ($missing)
                    <p class="aviso" role="status">Não foi possível mostrar a senha.</p>
                @endif
                <button type="button" class="suave" wire:click="reveal"><x-icone nome="seguranca" />Ver senha</button>
            @endif
        </section>
    @endif
</div>
