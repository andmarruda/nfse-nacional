# Decisões de arquitetura (ADR)

Uma decisão por arquivo. Formato: contexto, decisão, consequências. Decisão nova ou revertida
ganha número novo; ADR antigo não é reescrito, é marcado como substituído.

| Nº | Decisão | Situação |
|---|---|---|
| [0001](0001-arquitetura-em-camadas-com-portas.md) | Camadas com portas e adaptadores; domínio sem Laravel | Aceita |
| [0002](0002-idioma-do-codigo.md) | Domínio e API pública em português | Aceita |
| [0003](0003-leiaute-como-estrategia-gerada-do-xsd.md) | Leiaute como estratégia, com metadados gerados do XSD | Aceita |
| [0004](0004-endpoints-como-dado.md) | Endpoints e vigências em configuração | Aceita |
| [0005](0005-dinheiro-sem-float.md) | Valores monetários como decimal em texto | Aceita (cálculo substituído pelo 0012) |
| [0006](0006-situacao-pelos-eventos.md) | Situação da nota calculada pelos eventos | Aceita |
| [0007](0007-idempotencia-da-emissao.md) | Emissão idempotente pelo Id da DPS | Aceita |
| [0008](0008-multi-emitente.md) | Vários emitentes e certificados por contrato | Aceita |
| [0009](0009-modulo-municipio-separado.md) | APIs de município em módulo separado | Aceita |
| [0010](0010-algoritmos-de-assinatura-xml.md) | Algoritmos de assinatura XML | Aceita |
| 0011 | Motor de PDF do DANFSe | **A escrever na T-070** |
| [0012](0012-brick-math-no-lugar-de-bcmath.md) | `brick/math` no lugar de `bcmath` | Aceita |
| [0013](0013-forma-canonica-1-02-e-ajustes-para-1-01.md) | Forma canônica 1.02; 1.01 por ajustes | Aceita |
