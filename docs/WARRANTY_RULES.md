# Regras de garantia (CDC) — proposta para o Tecnocel

> PENDENTE DE VALIDAÇÃO JURÍDICA. Quem escreve não é advogado. Consulta em 2026-11-13.
> Marcações: CONFIRMADO (trecho do texto oficial lido), PROVÁVEL, POSSÍVEL, DESCONHECIDO.
> Referência: seções 11 e 15 do prompt mestre. Sistema multiempresa (D-01): as regras valem para todas as lojas.

Fonte: [Lei 8.078/1990, texto compilado](https://www.planalto.gov.br/ccivil_03/leis/l8078compilado.htm), lido diretamente no Planalto (ISO-8859-1 convertido) em 2026-11-13.

## 1. O que a lei diz (trechos do texto compilado)

| Artigo | Trecho / conteúdo | Marca |
|---|---|---|
| Art. 18, caput | Fornecedores de produtos de consumo duráveis ou não duráveis respondem solidariamente pelos vícios de qualidade ou quantidade que os tornem impróprios ou diminuam o valor. | CONFIRMADO |
| Art. 18, §1º | Não sanado o vício no prazo máximo de 30 dias, o consumidor pode exigir substituição, restituição da quantia paga ou abatimento proporcional do preço. | CONFIRMADO |
| Art. 18, §2º | As partes podem convencionar a redução ou ampliação do prazo do §1º, não inferior a 7 nem superior a 180 dias. | CONFIRMADO |
| Art. 24 | A garantia legal de adequação do produto ou serviço independe de termo expresso, vedada a exoneração contratual do fornecedor. | CONFIRMADO |
| Art. 20, caput | Fornecedor de serviços responde pelos vícios de qualidade que tornem o serviço impróprio ou diminuam o valor; o consumidor escolhe: I reexecução dos serviços, sem custo adicional e quando cabível; II restituição imediata da quantia paga; III abatimento proporcional do preço. | CONFIRMADO |
| Art. 20, §1º | A reexecução pode ser confiada a terceiros capacitados, por conta e risco do fornecedor. | CONFIRMADO |
| Art. 21 | No reparo de qualquer produto, é implícita a obrigação de usar componentes de reposição originais adequados e novos, ou que mantenham as especificações do fabricante, salvo autorização em contrário do consumidor. | CONFIRMADO (peça usada ou compatível: registrar autorização do cliente) |
| Art. 25 | É vedada a estipulação contratual de cláusula que impossibilite, exonere ou atenue a obrigação de indenizar. §1º: havendo mais de um responsável, respondem solidariamente. §2º: sendo o dano causado por componente ou peça incorporada, responde solidariamente o fabricante, construtor ou importador e o que realizou a incorporação. | CONFIRMADO |
| Art. 26, caput | O direito de reclamar por vícios aparentes ou de fácil constatação caduca em 30 dias (serviço e produto não duráveis) e 90 dias (serviço e produto duráveis). | CONFIRMADO |
| Art. 26, §1º | Inicia-se a contagem a partir da entrega efetiva do produto ou do término da execução dos serviços. | CONFIRMADO |
| Art. 26, §2º | Obstam a decadência: I, a reclamação comprovadamente formulada pelo consumidor perante o fornecedor até a resposta negativa correspondente, transmitida de forma inequívoca. | CONFIRMADO |
| Art. 26, §3º | Tratando-se de vício oculto, o prazo inicia-se no momento em que ficar evidenciado o defeito. | CONFIRMADO |
| Art. 50 | A garantia contratual é complementar à legal e será conferida mediante termo escrito (padronizado, com forma, prazo, local e ônus do consumidor). | CONFIRMADO (o detalhe do parágrafo único é PROVÁVEL) |
| Art. 50, parágrafo único | O termo deve ser padronizado e esclarecer em que consiste a garantia, a forma, o prazo e o lugar de exercício e os ônus do consumidor, entregue preenchido no ato do fornecimento. | CONFIRMADO |

O art. 26 usa "serviço" nos dois incisos (30 e 90 dias). Por isso a lei, sozinha, não diz qual prazo vale para conserto de celular: ver seção 5.

## 2. Implicações para o sistema

- A garantia legal existe sem termo e não pode ser reduzida por contrato nem por configuração (art. 24, CONFIRMADO).
- A garantia contratual é um acréscimo: soma-se à legal (art. 50, CONFIRMADO). A configuração da loja só pode ampliar a garantia, nunca reduzir.
- O sistema não fixa 30 ou 90 dias por conta própria; o valor vem de parâmetro da plataforma definido após parecer jurídico.
- Peça trocada tem fornecedor e garantia próprios; o art. 25 §2º indica responsabilidade solidária por peça incorporada (CONFIRMADO). Efeito prático para a loja: advogado.

## 3. Regras propostas (sugestão do analista)

1. **Datas a guardar por OS**, imutáveis depois de gravadas e com auditoria (usuário, loja, data):
   - concluido_em (término da execução do serviço);
   - disponibilizado_em (cliente avisado de que está pronto);
   - retirado_em (entrega efetiva);
   - defeito_constatado_em (vício oculto, art. 26 §3º);
   - reclamacao_em (reclamação formal registrada, art. 26 §2º);
   - resposta_negativa_em (resposta inequívoca ao cliente).
2. **Garantia legal**: duração em dias e marco inicial ficam em tabela de parâmetros da plataforma, definidos pelo parecer jurídico. A loja não edita esses dois valores.
3. **Garantia contratual**: campo opcional por loja, em dias, que só estende. Validação no servidor: total (legal + contratual) nunca menor que o legal; tentativa de reduzir é rejeitada e registrada. O termo escrito (art. 50) passa por validação jurídica antes da produção.
4. **Cobertura por item**: cada serviço ou peça da OS tem prazo próprio, nunca abaixo do legal.
5. **Critério "dentro do prazo"**: data de referência (defeito_constatado_em, ou a data da reclamação quando houver reclamação_em) menor ou igual a marco inicial + duração parametrizada, em dias corridos, comparando datas no fuso da loja. O sistema mostra qual marco e qual duração usou. Se a reclamação foi registrada dentro do prazo, vale a data dela (art. 26 §2º). Sem parâmetro jurídico definido, o sistema não calcula e mostra "pendente de definição". A decisão final é humana, com justificativa registrada.
6. **Exclusões** (mau uso, líquido, violação de lacre) são texto da loja, sujeitas a validação jurídica; não reduzem a garantia legal.
7. Alteração de parâmetro de garantia gera auditoria com usuário, loja e valor anterior.

## 3a. Prazo legal adotado (D-43)

90 dias (CDC art. 26, II, conferido no Planalto em 2026-11-20), contados da retirada do aparelho, que nunca vem antes do término do serviço (art. 26, §1º). A garantia contratual da loja se soma. Decisão do dono, sem parecer jurídico.

## 4. Retorno em garantia (D-03)

- Se o defeito reclamado é sobre o serviço ou a peça do conserto original e está no prazo, a loja conserta de graça. Defeito sem relação com o serviço feito = OS normal, paga.
- O sistema abre **nova OS vinculada à OS original** (referência obrigatória), com tipo "retorno em garantia".
- A **cobertura se refere ao item do conserto original** (serviço ou peça). O atendente indica qual item é reclamado; o sistema verifica o prazo daquele item. Defeito em outro componente não é coberto por esse vínculo.
- **Valor ao cliente = zero** na OS de garantia: o sistema não gera cobrança nem "a receber", e não entra em faturamento (D-04).
- **Custos** (peças, mão de obra, frete) são registrados na nova OS como **custo de garantia da loja**, separados de custo de OS paga, para relatório de custo de garantia.
- Registrar o motivo da classificação (coberto ou não) e quem decidiu.
- Se a nova OS for classificada como não coberta, vira OS normal com orçamento e aprovação (D-05).
- **Garantia sobre garantia (D-41):** o retorno coberto, consertado e entregue, sai com garantia nova, contada da nova entrega, como qualquer conserto.

## 5. Perguntas ao advogado

1. **30 ou 90 dias**: conserto de celular conta como serviço durável (90) ou não durável (30) no art. 26?
2. **Início da contagem**: término da execução do serviço, disponibilização ao cliente ou retirada? O §1º cita "término da execução dos serviços"; se a retirada vale como marco é POSSÍVEL, não pacífico.
3. Garantia do reparo e garantia das peças contam separadamente?
4. Termo de garantia (art. 50): um padrão da plataforma ou um por loja?
5. Reclamação dentro do prazo mas conserto após o fim dele: o sistema deve tratar como coberto (art. 26 §2º)?

## 6. Não verificado

- Art. 18 §6º em diante: não detalhado aqui.
- Jurisprudência e doutrina sobre contagem a partir da retirada; normas setoriais de assistência técnica de celulares: DESCONHECIDO.
- Arts. 20, 21 e 50 §único têm texto oficial lido (2026-11-13). As perguntas 1 e 2 da seção 5 seguem para o advogado: o art. 26 cita "serviço" tanto nos 30 quanto nos 90 dias.

Pendências do dono: encarregado (DPO) de cada loja e do Tecnocel; prazo em horas para aviso de incidente; respostas da seção 5; retenção por tipo de dado (LGPD_ANPD.md).
