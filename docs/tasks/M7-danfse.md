# M7: DANFSe

## T-070: NT 008, spec do leiaute do DANFSe e ADR-0011

**Ler:** SPEC-10; NT 008 v1.02 inteira (PDF oficial; cópia em
`rafael-negrao/nfse-nacional-service/doc/nt-008-se-cgnfse-danfse-v1.02-20260714.pdf`). Conferir
em gov.br se há versão mais nova e se saiu a nota técnica do DANFSe para IBS/CBS.

**Entregas**

- `docs/specs/SPEC-10a-leiaute-danfse.md`: cada bloco do documento, cada campo com sua origem no
  XML (caminho no leiaute), regras condicionais, dimensões, fontes, conteúdo e posição do
  QR Code, marcas-d'água, regras de paginação e de texto longo.
- `docs/adr/0011-motor-de-pdf.md`: comparação dos candidatos da SPEC-10 com um protótipo mínimo
  de cada (um bloco do leiaute), e a escolha.

**Aceite:** a SPEC-10a permite implementar sem reabrir a NT; toda afirmação dela aponta a
página ou seção da NT 008.

---

## T-071: DANFSe, driver local

**Ler:** SPEC-10, SPEC-10a, ADR-0011.

**Entregas**

- Contrato `GeradorDanfse`, `OpcoesDanfse`, `LeiauteDanfse` versionado.
- Driver `local` com o motor escolhido (dependência em `suggest`).
- Fonte embutida com licença livre, com o arquivo de licença no pacote.
- QR Code.

**Aceite:** critérios da SPEC-10. Geração de uma nota típica abaixo de 1 s e arquivo abaixo de
200 KB (ajustar o alvo no ADR se o motor não permitir, com justificativa).

---

## T-072: DANFSe, API fluente e driver ADN

**Ler:** SPEC-10 (API), SPEC-01 (DANFSe).

**Entregas**

- `Nfse::danfse($notaOuChaveOuXml)` com `pdf()`, `salvar()`, `resposta()`, `comSituacao()`.
- Quando recebe chave: busca XML local (persistência) ou na Sefin; busca situação se pedido.
- Driver `adn` (R-40), desligado por padrão, operação marcada `suspensa` no catálogo.
- Em `fake()`, devolve PDF real gerado da NFS-e sintética.

**Aceite:** exemplos de DANFSe da SPEC-01 passam; sem o motor instalado, erro diz qual pacote
instalar; FF-01 cobre R-40 como `suspensa`.
