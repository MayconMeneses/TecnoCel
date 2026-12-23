{{-- D-90: abertura "circuito ligando" na primeira pagina depois de entrar. So visual (aria-hidden): o conteudo da pagina
     ja esta embaixo e o foco fica nele. Fica no comeco do body para cobrir a tela desde o primeiro desenho. Some sozinha
     (entrada.css) ou com um toque ou tecla (entrada.js). A logo e uma imagem so, com o brilho pronto (mais leve). --}}
<div class="abertura" {{ ($molde ?? false) ? 'data-molde' : 'data-abertura' }} aria-hidden="true">
    <svg class="abertura-circuito" viewBox="0 0 1280 720" preserveAspectRatio="xMidYMid slice" focusable="false">
        <path d="M0 560 H170 L260 470 H470"/><path d="M0 640 H330 L400 570 H520"/>
        <path d="M1280 120 H1120 L1010 230 H820"/><path d="M1280 600 H1100 L1000 500 H800"/>
        <path d="M300 0 V110 L420 230 H520"/><path d="M980 720 V620 L880 520 H760"/>
    </svg>
    <img class="abertura-marca" src="{{ asset('brand/abertura/marca-acesa.webp') }}" alt="" width="840" height="795" fetchpriority="high">
</div>
