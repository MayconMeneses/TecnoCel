# Teste em aparelhos reais da loja

Lista para o dono (ou alguém da loja) seguir uma vez antes do uso real, nos aparelhos que a loja vai usar de verdade. Os testes automáticos já rodam o Chromium em 375 e 1280 px; isto cobre o que só um aparelho físico mostra: câmera, leitor de código, impressão, tela ao sol, rede da loja e o app do banco.

Usar a homologação (https://tecnocel.mmsystem.tech) e dados de teste (cliente "Teste", valores pequenos). Anotar em cada linha: PASS, FAIL (com o que aconteceu) ou NÃO SE APLICA. Data, aparelho e navegador no topo de cada bloco.

## 1. Celular do atendente (Android ou iPhone)

| # | O que fazer | Esperado | Resultado |
| --- | --- | --- | --- |
| 1 | Entrar com e-mail, senha e o código do app autenticador | Entra no painel, com o nome ao lado de "Bem-vindo" | |
| 2 | Instalar pelo navegador (menu "Adicionar à tela inicial" ou "Instalar app") | Ícone na tela inicial; abre numa janela própria | |
| 3 | Abrir OS nova: marca e modelo, defeito, desbloqueio informado com a senha | OS aberta com número; a senha não aparece na lista | |
| 4 | Anexar foto pela câmera do celular | Foto aparece em miniatura e abre ao tocar | |
| 5 | Vendas: ler o código de barras de um item pela câmera | Item entra no carrinho | |
| 6 | Venda no Pix de R$ 1,00 e ler o QR com o app do banco de outro celular (sem pagar) | O app mostra o nome da loja e R$ 1,00 | |
| 7 | Venda no dinheiro com troco | Mostra o troco certo | |
| 8 | Usar a tela ao sol, na calçada | Dá para ler os números e os botões | |
| 9 | Tema escuro e claro | Os dois legíveis | |

## 2. Computador do balcão (Windows)

| # | O que fazer | Esperado | Resultado |
| --- | --- | --- | --- |
| 10 | Instalar pelo Chrome ou Edge (ícone na barra de endereço) | Ícone na área de trabalho, janela própria | |
| 11 | Leitor de código de barras USB no campo do carrinho | Item entra sem digitar | |
| 12 | Imprimir o termo de garantia do conserto na impressora da loja | Sai legível, com a linha de assinatura | |
| 13 | Imprimir o termo de uma venda de aparelho | Sai legível, com as parcelas ou o troco | |
| 14 | Crédito parcelado com a maquininha cadastrada e conferir na própria maquininha | O total e as parcelas da tela batem com a maquininha | |
| 15 | Relatório do mês e o arquivo CSV aberto no Excel | Acentos certos; números iguais aos da tela | |

## 3. Tablet ou celular do técnico

| # | O que fazer | Esperado | Resultado |
| --- | --- | --- | --- |
| 16 | Entrar como técnico | Vê só as OS dele; não vê valores da loja | |
| 17 | Ver a senha de desbloqueio da OS atribuída | Mostra a senha; aparece na Auditoria quem viu | |
| 18 | Registrar diagnóstico e anexar foto | Grava e mostra no histórico | |

## 4. Rede da loja

| # | O que fazer | Esperado | Resultado |
| --- | --- | --- | --- |
| 19 | Usar no Wi-Fi da loja e no 4G | Abre em poucos segundos nos dois | |
| 20 | Tirar o cabo ou o Wi-Fi no meio de uma venda e voltar | Avisa o erro; nada gravado pela metade; repetir funciona | |

Quando terminar, o resultado entra em `docs/TEST_EVIDENCE.md` (sem nome, telefone ou documento de cliente real).
