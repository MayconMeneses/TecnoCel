{{-- D-90: abertura "circuito ligando" na primeira pagina depois de entrar. So visual (aria-hidden): o conteudo da pagina
     ja esta embaixo e o foco fica nele. Some sozinha (entrada.css) ou com um toque ou tecla (entrada.js). --}}
<div class="abertura" data-abertura aria-hidden="true">
    <svg class="abertura-circuito" viewBox="0 0 1280 720" preserveAspectRatio="xMidYMid slice" focusable="false">
        <path d="M0 560 H170 L260 470 H470"/><path d="M0 640 H330 L400 570 H520"/>
        <path d="M1280 120 H1120 L1010 230 H820"/><path d="M1280 600 H1100 L1000 500 H800"/>
        <path d="M300 0 V110 L420 230 H520"/><path d="M980 720 V620 L880 520 H760"/>
    </svg>
    <div class="abertura-marca">
        <div class="abertura-simbolo">
            @foreach ([1 => [80, 144], 2 => [81, 212], 3 => [74, 214], 4 => [103, 224]] as $n => [$largura, $altura])
                <img class="b{{ $n }}" src="{{ asset('brand/abertura/barra'.$n.'.webp') }}" alt="" width="{{ $largura }}" height="{{ $altura }}">
            @endforeach
        </div>
        <img class="abertura-nome" src="{{ asset('brand/abertura/texto.webp') }}" alt="" width="980" height="189">
    </div>
</div>
