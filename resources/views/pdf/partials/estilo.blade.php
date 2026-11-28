{{-- Estilo comum dos termos de garantia em PDF (venda D-56 e conserto D-66). --}}
    @page { margin: 13mm 15mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5pt; color: #1b1f24; line-height: 1.32; }
    h1 { font-size: 15pt; margin: 0 0 2mm; color: #0b4f9c; }
    h2 { font-size: 10.5pt; margin: 4mm 0 1.5mm; color: #0b4f9c; border-bottom: 1px solid #c9d3df; padding-bottom: 1mm; }
    .cabeca-tabela { width: 100%; margin: 0 0 4mm; border-collapse: collapse; border-bottom: 2px solid #0b4f9c; }
    .cabeca-tabela td { border: none; padding: 0 0 3mm; vertical-align: middle; }
    .cabeca-dados p, .dados p { margin: 0.5mm 0; }
    .cabeca-logo { width: 45mm; text-align: right; }
    .cabeca-logo img { max-width: 45mm; max-height: 24mm; }
    .faixa { background: #eef3f9; padding: 2.5mm 3mm; margin: 3mm 0; }
    .faixa span { margin-right: 6mm; }
    table { width: 100%; border-collapse: collapse; margin-top: 3mm; }
    th, td { border: 1px solid #c9d3df; padding: 2mm; text-align: left; }
    th { background: #eef3f9; font-size: 9pt; }
    .num { text-align: right; white-space: nowrap; }
    ul { margin: 1mm 0 0 0; padding-left: 5mm; }
    li { margin: 0.4mm 0; }
    ol { margin: 1mm 0 0 0; padding-left: 5mm; }
    .quebra { page-break-before: always; }
    .assinaturas { width: 100%; margin-top: 12mm; }
    .assinaturas td { border: none; width: 50%; padding: 0 4mm; text-align: center; vertical-align: top; }
    .linha { border-top: 1px solid #1b1f24; margin: 0 4mm 1mm; padding-top: 1mm; }
    .rodape { margin-top: 5mm; font-size: 8pt; color: #5b6573; }
    /* Marca d'agua: fixa, repete em todas as paginas, atras do texto (vem antes no documento). */
    .marca-dagua { position: fixed; z-index: -1; }
    .marca-dagua img { display: block; }
