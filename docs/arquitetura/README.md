# Arquitetura do Tecnocel em imagem

`atlas-tecnocel.html` é o desenho oficial da arquitetura (D-112). Abra com dois cliques: funciona no navegador, sem internet.

- **Círculo ou esfera:** cada traço é um arquivo, cada curva é uma ligação real entre classes.
- **Caminho:** os passos numerados mostram uma requisição do Nginx até as tabelas da loja, e quem responde por cada um (aplicação ou banco).

## Como se atualiza

- A cada commit, o atlas é refeito com o código que está entrando e vai junto. Para ligar isso em uma cópia nova do projeto, uma única vez: `git config core.hooksPath .githooks`
- No GitHub, a conferência "Arquitetura" acusa erro se o atlas não corresponder ao código.
- À mão: `node scripts/arquitetura/gerar.mjs`

Não edite o HTML: mude `scripts/arquitetura/modelo.html` (aparência) ou `scripts/arquitetura/gerar.mjs` (leitura do código e passos do caminho). Os textos dos passos são escritos à mão; se um arquivo citado sair do projeto, o gerador para e avisa.

## O que fica de fora

Telas Blade, testes e configuração. As decisões e o porquê de cada parte estão em `docs/ARCHITECTURE.md`.
