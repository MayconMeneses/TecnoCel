{{-- D-104: etiqueta do aparelho. O QR ocupa a altura util e o texto fica ao lado; preto puro para a impressora termica. --}}
@php($lado = $size->height() - 4)
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Etiqueta da OS {{ $protocol }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; color: #000; font-family: 'DejaVu Sans', sans-serif; }
        .qr { position: absolute; top: 2mm; left: 1.5mm; width: {{ $lado }}mm; height: {{ $lado }}mm; }
        .texto { position: absolute; top: 3mm; left: {{ $lado + 2.5 }}mm; width: {{ $size->width() - $lado - 4 }}mm; }
        .os { font-size: 6pt; }
        .numero { font-size: {{ $size->width() >= 50 ? 10 : 8 }}pt; font-weight: bold; }
        .aparelho { margin-top: 1mm; font-size: 6.5pt; line-height: 1.15; }
    </style>
</head>
<body>
    <img class="qr" src="{{ $qr }}" alt="">
    <div class="texto">
        <div class="os">OS</div>
        <div class="numero">{{ $protocol }}</div>
        <div class="aparelho">{{ $device }}</div>
    </div>
</body>
</html>
