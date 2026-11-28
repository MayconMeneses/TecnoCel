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

## Atualização de 2026-11-28 (pedido do dono: "iPhone 18 e suas versões, Galaxy A10 e suas versões... pesquise em no mínimo 10 sites")

Modelos ainda em circulação acrescentados à lista pronta, dos lançados em 2019 (e iPhone desde o 6s) até novembro de 2026. Capacidades em GB; quando nenhuma fonte lida trouxe a capacidade, o modelo entra com a lista vazia e a loja digita (o catálogo só sugere, D-61).

| # | Site | O que confirmou |
|---|---|---|
| 1 | en.wikipedia.org — List of iPhone models | iPhone 5s a iPhone 18 Pro Max, 17e e iPhone Duo, com capacidades |
| 2 | support.apple.com/pt-br/108044 | Nomes oficiais em português, do iPhone X ao iPhone Duo |
| 3 | apple.com/newsroom (2026-09) | iPhone 18 Pro e 18 Pro Max: 256 GB, 512 GB, 1 TB e 2 TB |
| 4 | en.wikipedia.org — Samsung Galaxy A, S e Z series | Galaxy A de 2019 a 2026, S10 ao S26, Z Flip3/Fold3 ao Flip8/Fold8, com capacidades |
| 5 | samsung.com/br | Nomes atuais à venda no Brasil: S26, Z Fold8, Z Flip8, A57 5G e A37 5G |
| 6 | oficinadanet.com.br | Moto G lançados no Brasil (2016 a 2026) com capacidades dos de 2024 a 2026; catálogo de celulares Xiaomi |
| 7 | en.wikipedia.org — Motorola Moto | Nomes das linhas Moto G e Moto E, até G17, G57, G67, G77 e G96 |
| 8 | tecmundo.com.br | Moto G 2026; Redmi Note 10, 11 e 12 no Brasil |
| 9 | techtudo.com.br | Lançamentos Motorola 2026; Edge 70 Fusion (256 GB) |
| 10 | tecnoblog.net | Edge 70 (256 e 512 GB); Redmi Note 9, 9S e 9 Pro; Note 10S e 10 Pro |
| 11 | canaltech.com.br | Redmi Note 10S e 10 Pro (64 e 128 GB) |
| 12 | diariodepernambuco.com.br e oficinadanet.com.br | Linha Redmi Note 15 no Brasil (4G 256 GB; 5G 256 e 512 GB; Pro 5G 512 GB) |
| 13 | zoom.com.br e mixvale.com.br | Datas de lançamento Motorola 2026; linha Edge 70 no Brasil |

Não lidos: GSMArena (cobra acesso de robôs, HTTP 402), TudoCelular (limite de acessos, HTTP 429), site da Motorola Brasil (erro 500).
Ficaram sem capacidade (a loja digita): Galaxy Note10 e Note20; Moto E e Moto G de 2019 a 2023 e alguns de 2026 (G57, G87, G96 e versões Power); Redmi/Poco anteriores a 2023 e os de 2026 sem ficha confirmada.
Galaxy S23+: a tabela da Wikipédia junta S23 e S23+ na mesma célula (128, 256 e 512 GB); mantido como a fonte traz.
