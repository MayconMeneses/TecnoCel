# Pesquisa: estilos de botão por função (D-64)

Consulta em 2026-11-27, pedido do dono ("pesquisar em no mínimo 10 sites e escolher os ideais para cada função"). Lidas as páginas de botão de 11 sistemas de design. Resumo com palavras próprias; nada copiado além de nomes de variantes.

| # | Sistema | Página | O que trouxe |
|---|---|---|---|
| 1 | Material Design 3 (Google) | m3.material.io/components/buttons/guidelines | Cinco estilos em ordem de ênfase: elevado, cheio, cheio tonal, contorno e texto. O cheio vai na ação mais importante; botões demais quebram a hierarquia. |
| 2 | Apple Human Interface Guidelines | developer.apple.com/design/human-interface-guidelines/buttons | Estilo proeminente para a ação mais provável; distinguir a preferida pelo estilo, não pelo tamanho; papel destrutivo; espaço em volta do botão. |
| 3 | IBM Carbon | carbondesignsystem.com/components/button/usage | Primário uma vez por tela; secundário só junto do primário; terciário e fantasma para ações menores; perigo para excluir ou remover, em três estilos (cheio, terciário e fantasma). |
| 4 | Atlassian | atlassian.design/components/button/usage | Não desabilitar o botão de enviar; rótulos curtos começando por verbo; alinhamento à esquerda em formulários. |
| 5 | GitHub Primer | primer.style/product/components/button | Primário com moderação; padrão; invisível; perigo normalmente atrás de confirmação; o estado de carregando troca só o ícone. |
| 6 | Microsoft Fluent 2 | fluent2.microsoft.design/components/web/react/core/button/usage | Um primário por área; botão desabilitado explica o porquê; contraste 4,5:1 no texto e 3:1 no ícone; rótulo com verbo. |
| 7 | Ant Design | ant.design/components/button | Primário, padrão, tracejado, texto e link, mais os modificadores perigo, fantasma e carregando; no máximo um primário por seção. |
| 8 | GOV.UK Design System | design-system.service.gov.uk/components/button | Evitar vários botões principais na mesma página; botão secundário e botão de aviso (destrutivo); ação principal alinhada à esquerda do formulário. |
| 9 | shadcn/ui | ui.shadcn.com/docs/components/button | Variantes padrão, contorno, secundário, fantasma, destrutivo e link; tamanhos só de ícone; indicador girando dentro do botão. |
| 10 | DaisyUI | daisyui.com/components/button | Cores por papel (primário, sucesso, aviso, erro), estilos suave, contorno, tracejado, fantasma e link, mais o indicador de carregamento. |
| 11 | Radix Themes | radix-ui.com/themes/docs/components/button | Variantes por estilo; o indicador de carregamento ocupa o lugar do conteúdo e mantém o tamanho; ícones dentro com espaço automático. |

Não lidos: Shopify Polaris (redireciona para outro endereço) e Flowbite (acesso negado). Não entram na escolha.

## Escolha por função

| Função no Tecnocel | Estilo | Por quê (quem recomenda) | Onde |
|---|---|---|---|
| Ação principal da área (salvar, registrar venda, finalizar venda, enviar orçamento, entrar) | **principal**: cheio, degradê azul da marca | Cheio para a ação mais provável, um por área (Material, Apple, Carbon, Fluent, Ant, GOV.UK) | `.principal` (já usada) |
| Ação secundária e navegação (página anterior/próxima, mostrar relatório, trocar cliente) | **padrão**: contorno sobre a superfície, tom da marca ao passar o mouse | Contorno/padrão ao lado do principal (Carbon, Primer, Ant, shadcn) | todo `button` e `.botao` |
| Ferramenta ou saída (ler pela câmera, exportar CSV) | **suave**: tom claro da marca, sem borda | Tonal/suave para ação útil que não é a principal (Material, DaisyUI, Radix) | `.suave` |
| Ação destrutiva (anular, estornar, excluir, arquivar, remover, recusar, revogar, encerrar, desativar, tirar do carrinho) | **perigo**: contorno vermelho, cheio vermelho só no toque; sempre com confirmação ou formulário | Perigo terciário por padrão e confirmação antes (Carbon, Primer, Ant, GOV.UK, Apple) | `.perigo`, conferido por teste |
| Ação de menor peso | **fantasma**: sem fundo nem borda | Fantasma/invisível (Carbon, Primer, shadcn) | `.fantasma` |
| Enviando | aro girando no botão que disparou o envio, sem script (o Livewire marca `data-loading`) | Carregando dentro do botão (Primer, Ant, shadcn, Radix) | `button[data-loading]` |
| Desabilitado | apagado e sem sombra; usar pouco | Evitar desabilitar e explicar o porquê (Atlassian, Primer, Fluent) | `button:disabled` |

Regras mantidas: foco visível, alvo de 44 px, contraste AA nos dois temas (medido no tema.spec), animação desligada com `prefers-reduced-motion`.
