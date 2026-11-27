# Lista pronta de aparelhos (D-61)

Fonte dos dados de `app/Domain/Devices/Catalog/Brands/*.php`: marcas, modelos e capacidades de armazenamento que aparecem para escolher na venda, no estoque e na OS. Consulta em 2026-11-27.

## Estado dos dados

- **PROVÁVEL** no geral (AGENTS.md §16). As capacidades vêm de fichas de fabricantes e de lojas, e de conhecimento prévio conferido por amostra. Não há tabela oficial única por modelo para o Brasil.
- A lista **só sugere**. Venda, estoque e OS gravam o texto escolhido ou digitado, e a tela sempre aceita outro armazenamento.
- Quando a loja usa um modelo ou uma capacidade que não está na lista, ele fica guardado no catálogo da própria loja (`device_models`) e aparece na próxima vez. A lista pronta não muda por isso.
- Relógio e fone/caixa de som ficam **sem capacidades**: o armazenamento não é decisivo na venda desses itens e não há fonte confiável por modelo.

## Conferências feitas na consulta

| Item | O que a fonte mostrou | Fonte | Estado |
|---|---|---|---|
| iPhone 17, iPhone Air, iPhone 17 Pro e 17 Pro Max | 17: 256 e 512 GB; Air e 17 Pro: 256 GB, 512 GB e 1 TB; 17 Pro Max: até 2 TB. A linha começa em 256 GB | [MacRumors](https://www.macrumors.com/2025/09/09/2025-iphone-lineup-storage-and-prices/), [suporte Apple](https://support.apple.com/125091) | CONFIRMADO |
| Galaxy A56, A36, A26, A17 e A07 | A56: 128 e 256 GB; A36: 128 e 256 GB (anúncio da Samsung Brasil); A17: 128 e 256 GB; A07: 64, 128 e 256 GB; A26: a loja oficial mostra 256 GB e há citação de 128 GB | [Samsung Newsroom Brasil](https://news.samsung.com/br/o-seu-primeiro-smartphone-galaxy-com-ai-samsung-apresenta-galaxy-a56-a36-e-a26-com-evolucao-da-inteligencia-artificial), [Samsung loja](https://vip.samsung.com.br/mobile/smartphone/galaxy-a), [Mercado Livre](https://www.mercadolivre.com.br/blog/melhor-galaxy-a56-versoes) | PROVÁVEL (A26 com 128 GB não confirmado em fonte oficial) |
| Moto g86, g56, g06, g15, g35 e Edge 60 | g86: 256 GB nas lojas e 512 GB citado pela Motorola; g56: 256 GB; g06: 128 e 256 GB; g15: 128 e 256 GB; g35: 128 e 256 GB; Edge 60: 512 GB | [Motorola News](https://motorolanews.com/br/tag/moto-g86/), [Olhar Digital](https://olhardigital.com.br/2026/06/18/reviews/motorola-em-destaque-uma-selecao-de-smartphones-5g-para-todos-os-bolsos/) | PROVÁVEL |

## Como corrigir

- **Errado na lista pronta:** corrigir o arquivo da marca em `app/Domain/Devices/Catalog/Brands/` e registrar aqui a fonte e a data.
- **Faltou um modelo ou uma capacidade:** a loja escreve na tela e o sistema guarda; não precisa mudar o código.
