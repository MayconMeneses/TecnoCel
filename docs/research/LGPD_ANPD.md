# Pesquisa LGPD e ANPD — Tecnocel multiempresa

> PENDENTE DE VALIDAÇÃO JURÍDICA. Quem escreve não é advogado. Consulta em 2026-11-13.
> Marcações: CONFIRMADO (texto oficial lido em 2026-11-13), PROVÁVEL (conhecimento próprio, texto não lido), POSSÍVEL, DESCONHECIDO.
> Referência: seções 10, 22, 29 e 29.1 do prompt mestre. Texto da LGPD lido no Planalto (compilado, com alterações até a Lei 15.352/2026); Res. CD/ANPD 15/2024 lida no DOU (in.gov.br); Res. 2/2022 e página de incidente lidas em gov.br/anpd.

Fontes: [LGPD compilada](https://www.planalto.gov.br/ccivil_03/_ato2015-2018/2018/lei/l13709compilado.htm); [ANPD, comunicação de incidente](https://www.gov.br/anpd/pt-br/canais_atendimento/agente-de-tratamento/comunicado-de-incidente-de-seguranca-cis) (modificada em 26/08/2026); [Resolução CD/ANPD 15/2024 (DOU)](https://www.in.gov.br/en/web/dou/-/resolucao-cd/anpd-n-15-de-24-de-abril-de-2024-556243024); [Resolução CD/ANPD 2/2022](https://www.gov.br/anpd/pt-br/acesso-a-informacao/institucional/atos-normativos/regulamentacoes_anpd/resolucao-cd-anpd-no-2-de-27-de-janeiro-de-2022); [CDC](https://www.planalto.gov.br/ccivil_03/leis/l8078compilado.htm).

## 1. Papéis (D-01 e D-07)

- Definições (art. 5º, CONFIRMADO): controlador é quem decide sobre o tratamento (VI); operador "realiza o tratamento de dados pessoais em nome do controlador" (VII); encarregado é o canal entre controlador, titulares e ANPD (VIII).
- Sistema único, vários clientes-lojas, dados isolados por loja (D-01). Cada **loja é controladora** dos dados de seus clientes. PROVÁVEL (enquadramento; o guia da ANPD sobre agentes de tratamento não foi lido).
- O **Tecnocel é operador** quando trata esses dados em nome da loja, só conforme as instruções dela. Art. 39: "O operador deverá realizar o tratamento segundo as instruções fornecidas pelo controlador" (CONFIRMADO). Art. 42 §1º, I: o operador responde solidariamente se descumprir a lei ou as instruções lícitas (CONFIRMADO). Sem finalidade própria sobre dados de clientes das lojas.
- O Tecnocel é **controlador** dos dados que trata para fins próprios: contas dos usuários, cobrança da assinatura, logs da plataforma. A definir e documentar. POSSÍVEL.
- Cada usuário pertence a uma loja (D-07). O administrador da plataforma só cria, suspende e reativa lojas e **não acessa dados de clientes**; suporte com acesso a dados exigiria autorização da loja e log. Defesa técnica: Policies do Laravel e RLS no PostgreSQL (D-08).
- Hospedagem, e-mail e WhatsApp/Meta são suboperadores. POSSÍVEL.
- Senha ou padrão do aparelho nunca é armazenado (D-06): minimização, só o registro de que o cliente informou ou desbloqueou.

## 2. Bases legais por finalidade (sugestão; incisos do art. 7º CONFIRMADOS)

Art. 7º lido: I consentimento; II obrigação legal ou regulatória; V "execução de contrato ou de procedimentos preliminares relacionados a contrato do qual seja parte o titular, a pedido do titular"; VI exercício regular de direitos em processo; IX legítimo interesse do controlador ou de terceiro, exceto se prevalecerem direitos e liberdades do titular; X proteção do crédito. §6º: a dispensa de consentimento não desobriga os demais deveres e princípios. A escolha da base por finalidade abaixo segue PROVÁVEL (decisão jurídica).

| Finalidade | Base sugerida | Análise |
|---|---|---|
| Cadastro de cliente e OS | Execução de contrato / procedimentos preliminares (art. 7º, V) | Só nome, telefone, WhatsApp; sem CPF/endereço sem necessidade |
| Financeiro | Obrigação legal e execução de contrato | Prazos fiscais: DESCONHECIDO |
| Aprovação de orçamento (D-05) | Execução de contrato | Registrar canal, quem aprovou e versão |
| Fotos do aparelho | Execução de contrato; legítimo interesse (prova do estado) | Podem conter dados incidentais |
| Mensagens de andamento da OS | Execução de contrato | Transacional: não precisa de consentimento; não misturar com oferta |
| Pós-venda por WhatsApp (D-09) | **Consentimento** específico e separado, ou legítimo interesse | Ver análise abaixo |
| Marketing | Consentimento | Sem consentimento genérico |
| Logs e auditoria | Legítimo interesse e segurança (art. 46) | Minimizar dados pessoais |
| Defesa em garantia/reclamação | Exercício regular de direitos (art. 7º, VI) | Justifica reter OS e fotos |

**Análise pós-venda/marketing:** pesquisa de satisfação ou aviso de revisão ligada a serviço recém-prestado pode ter apoio em legítimo interesse (exige teste de balanceamento e opção fácil de recusa) — POSSÍVEL. Oferta comercial e campanhas devem usar consentimento. Recomendação: consentimento separado, registrado (quando, texto, canal) e revogável com facilidade, para todo pós-venda; custo e regras da Meta confirmados antes de ativar (D-09). A decisão final é jurídica.

## 3. Direitos do titular (art. 18, CONFIRMADO)

Art. 18, incisos I a IX: confirmação da existência de tratamento, acesso, correção, anonimização/bloqueio/eliminação de dados desnecessários ou excessivos, portabilidade, eliminação dos dados tratados com consentimento (salvo art. 16), informação sobre uso compartilhado, informação sobre a possibilidade de não consentir, revogação do consentimento. Os direitos são exercidos "mediante requerimento expresso do titular" a agente de tratamento (§3º); se não for possível atender de imediato, o controlador responde com as razões ou indica quem é o agente (§4º). Pedido vai à loja (controladora); o Tecnocel oferece ferramentas de busca, exportação, correção e eliminação por loja e apoia no prazo. Eliminação convive com retenção do art. 16. Prazo numérico de resposta: não consta no trecho lido do art. 18; DESCONHECIDO.

## 4. Princípios e deveres (arts. 6, 9, 16, 37 a 42, 46 a 48: CONFIRMADO)

- Art. 6: boa-fé e os princípios de finalidade, adequação, necessidade, livre acesso, qualidade dos dados, transparência, segurança, prevenção, não discriminação, responsabilização e prestação de contas.
- Art. 9: "acesso facilitado às informações sobre o tratamento", de forma "clara, adequada e ostensiva": aviso de privacidade.
- Art. 16: eliminação "após o término de seu tratamento", com conservação autorizada para obrigação legal ou regulatória, estudo por órgão de pesquisa, transferência a terceiro e uso exclusivo do controlador anonimizado.
- Art. 37: controlador e operador "devem manter registro das operações de tratamento". Art. 38: a ANPD pode determinar relatório de impacto.
- Art. 41: "O controlador deverá indicar encarregado"; identidade e contato divulgados publicamente, de preferência no site (§1º). Res. 2/2022 art. 11: agente de pequeno porte não é obrigado a indicar encarregado, mas deve oferecer canal de comunicação com o titular.
- Art. 42: quem causar dano em violação à legislação de proteção de dados deve repará-lo; controladores diretamente envolvidos respondem solidariamente.
- Art. 46: agentes de tratamento "devem adotar medidas de segurança, técnicas e administrativas aptas a proteger os dados pessoais". Art. 48: o **controlador** comunica a ANPD e o titular o incidente que possa acarretar risco ou dano relevante (§1º lista o conteúdo mínimo).

## 5. IMEI e fotos

- IMEI ligado a cliente e OS pode ser dado pessoal; tratar assim por precaução. POSSÍVEL; sem orientação da ANPD localizada.
- Fotos só do aparelho; avisar para não fotografar tela com conteúdo pessoal; remover EXIF; armazenar em área privada com link temporário (seção 22).

## 6. Retenção (SUGESTÃO do analista; nenhum prazo é legal)

**Adotada em 2026-11-20 pela D-44** (tabela em DECISIONS.md), com textos conferidos no Planalto em 2026-11-20: CDC arts. 26 e 27, LGPD arts. 6º III, 15 e 16, Marco Civil art. 15. A tabela abaixo é o rascunho original.

| Dado | Sugestão | Justificativa |
|---|---|---|
| Cliente ativo | Enquanto houver relação; revisão periódica | Necessidade |
| OS | Garantia + prazo prescricional a definir pelo jurídico | Defesa de direitos |
| Financeiro | Prazo fiscal/contábil: DESCONHECIDO | Obrigação legal |
| Fotos | Fim da garantia + folga | Prova do estado |
| Logs de acesso | Prazo a definir (Marco Civil: conferir) | Segurança |
| Mensagens | Curto, a definir | Minimização |
| Consentimentos | Enquanto o tratamento durar + prova | Prestação de contas |
| Backups | Rotação com expurgo | Seção 30 |

## 7. Contrato loja × Tecnocel deve prever (sugestão)

1. Objeto, finalidades, tipos de dados e de titulares; papéis (loja controladora, Tecnocel operador).
2. Instruções documentadas da loja; proibição de uso para finalidade própria do Tecnocel.
3. Medidas de segurança mínimas (seções 20 a 28 do prompt), incluindo isolamento por loja (RLS).
4. Lista de suboperadores e regra para trocá-los.
5. Apoio aos direitos dos titulares e prazo.
6. Aviso de incidente à loja com prazo em horas (decisão do dono).
7. Devolução/eliminação dos dados no fim do contrato e janela de exportação.
8. Registro das operações; auditoria e prestação de informações.
9. Responsabilidade e regresso (art. 42, conferir).
10. Proibição de acesso do administrador da plataforma a dados de clientes (D-07).
11. Encarregado de cada parte.

## 8. Incidentes — Resolução CD/ANPD 15/2024 (CONFIRMADO, texto do DOU lido)

- Quem comunica: art. 4º, "O controlador deverá comunicar à ANPD e ao titular" (CONFIRMADO). A loja comunica; o Tecnocel, como operador, avisa a loja e fornece os dados técnicos.
- Risco relevante (art. 5º): afetar significativamente direitos fundamentais e, cumulativamente, envolver dados sensíveis, de crianças/adolescentes/idosos, financeiros, de autenticação, sigilosos ou em larga escala (CONFIRMADO). Dados de autenticação entram no critério.
- Prazo: art. 6º, "três dias úteis", contados do conhecimento de que o incidente afetou dados pessoais (§1º); art. 9º repete três dias úteis para o titular (CONFIRMADO).
- Pequeno porte: art. 6º §8º, prazos "contados em dobro" para agentes de pequeno porte da Res. 2/2022 (CONFIRMADO). Ficam fora do regime quem faz tratamento de alto risco ou passa do limite de receita (Res. 2/2022, art. 3º, CONFIRMADO). Se loja e Tecnocel se enquadram: DESCONHECIDO (depende do faturamento).
- Canal: feita pelo encarregado ou representante legal do controlador, por peticionamento eletrônico no SEI!ANPD, com formulário preliminar ou completo e prova de representação; complemento por peticionamento intercorrente (página da ANPD, CONFIRMADO). Destina-se só a controladores.
- Registro interno de todo incidente: não lido; POSSÍVEL.

## 9. Não verificado

- Guia da ANPD sobre agentes de tratamento (controlador/operador): o endereço tentado retornou 404; o enquadramento da seção 1 segue PROVÁVEL. IMEI e fotos: sem fonte oficial.
- Arts. 8º, 17, 40, 43 a 45 e 47 da LGPD e demais artigos das Res. 15/2024 e 2/2022 não foram lidos.
- Marco Civil, normas fiscais e políticas da Meta.

Observação: o texto compilado lido traz o art. 5º, VIII, com redação da Lei 15.352/2026; o advogado deve confirmar o alcance.

Pendências do dono: encarregado (DPO) de cada loja e do Tecnocel; prazo contratual em horas para aviso de incidente; respostas ao advogado (WARRANTY_RULES.md); retenção por dado (seção 6 é sugestão).
