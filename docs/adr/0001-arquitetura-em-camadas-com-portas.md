# ADR-0001: Camadas com portas e adaptadores

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

O pacote é para Laravel, mas o que ele faz (montar XML fiscal, assinar, falar com o governo) não
tem nada de Laravel. As duas coisas evoluem em ritmos diferentes: o Laravel lança versão maior
todo ano; o leiaute fiscal mudou três vezes em 2026.

## Decisão

Quatro camadas: `Dominio`, `Aplicacao`, `Infra`, `Laravel`. O domínio define contratos (portas) e
não depende de nada externo. A infraestrutura implementa os contratos. A camada Laravel só liga as
peças no container e oferece a fachada, comandos, jobs e eventos.

## Consequências

- Atualizar de versão do Laravel toca uma pasta.
- O núcleo é testável sem subir o framework, o que deixa a suíte rápida.
- Há mais arquivos do que num pacote "tudo no ServiceProvider". O custo é aceito porque a
  alternativa mistura regra fiscal com framework e torna cada nota técnica uma cirurgia.
- A regra é verificada pela FF-02. Sem verificação automática ela se perde em meses.
