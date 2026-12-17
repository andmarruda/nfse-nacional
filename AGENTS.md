# Instruções para quem executa (pessoa ou modelo)

Este repositório está na fase de **execução de um plano já escrito**. O plano está em `docs/`.
Sua função é implementar as tarefas, não replanejar.

## Ordem de leitura

1. `docs/tasks/README.md`: ordem, estado, definição de pronto.
2. `docs/arquitetura/visao-geral.md` e `docs/arquitetura/fitness-functions.md`.
3. `docs/adr/README.md` (e os ADRs que a tarefa citar).
4. A tarefa, no arquivo do marco, e as specs que ela lista em **Ler**.
5. `docs/pesquisa/inventario-api.md` e `docs/pesquisa/armadilhas.md` quando a tarefa tocar a API.

## Regras

1. **Uma tarefa por vez, uma branch e um PR por tarefa.** Não adiante trabalho de outra tarefa.
2. **Não invente fato fiscal.** Código de rejeição, nome de campo, valor de enumeração, URL,
   formato de identificador e regra de leiaute vêm de: XSD em `resources/xsd`, Swaggers em
   `docs/referencia/openapi`, documentos de `docs/pesquisa`, ou documento oficial citado. Se não
   achar, pare e pergunte. Um palpite plausível aqui vira nota fiscal rejeitada em produção.
3. **Marcas de confiança** (`docs/pesquisa/fontes.md`): `[OFICIAL]` pode ser usado; `[CAMPO]`
   pode orientar projeto, mas vira teste e fica registrado como não verificado; `[VERIFICAR]`
   exige resolver ou isolar atrás de configuração antes de codificar em cima.
4. **Divergência entre spec e fonte oficial:** a fonte oficial ganha. Corrija a spec no mesmo PR
   e diga isso na descrição.
5. **Decisão de arquitetura nova** ou mudança de uma existente: novo ADR, no mesmo PR.
6. **Segredos e dados pessoais:** nunca versionar certificado, senha, PFX, PEM, CNPJ/CPF de
   terceiros reais nem XML fiscal real sem anonimizar. Certificados de teste são gerados na
   execução dos testes.
7. **Rede:** a suíte padrão não chama gov.br. Integração real fica no grupo `integracao`, só
   contra produção restrita.
8. **Fitness functions não se desligam.** Se uma ficar vermelha, o defeito está na mudança. Só
   altere uma fitness function em PR próprio, com ADR.
9. **Camadas:** `Dominio` não importa `Illuminate`. Se precisar de algo do Laravel no domínio,
   crie um contrato no domínio e implemente na camada `Laravel` ou `Infra`.
10. **Idioma:** domínio e API pública em português sem acento; campos crus com o nome do leiaute
    (ADR-0002). Documentação e mensagens em português.
11. **Dinheiro nunca é `float`** (ADR-0005).
12. **`POST` nunca é repetido automaticamente** (ADR-0007, SPEC-12).
13. Ao terminar: atualizar o estado em `docs/tasks/README.md`.

## Quando parar e perguntar ao Anderson

- A tarefa depende de artefato que você não consegue baixar (T-002).
- Precisa de certificado ou de teste em produção restrita (T-003).
- Um `[VERIFICAR]` bloqueia e não há como isolar.
- Uma das decisões D-1 a D-6 de `docs/tasks/README.md` afeta o que você vai escrever e o padrão
  adotado parece errado para o caso.

## Comandos (existem a partir da T-001)

```bash
composer verificar        # testes + PHPStan + Pint + fitness functions
composer test
composer analisar
composer formatar
composer gerar-leiautes   # a partir da T-020
```
