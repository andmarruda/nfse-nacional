# Documentos oficiais de referência

Não entram no pacote (`export-ignore` em `docs/`). Origem provisória: `rafael-negrao/nfse-nacional-service`,
commit `5854102`, pasta `doc/` (cópia de 17/12/2026, T-002). **Não foram baixados do gov.br**; conferir
com a fonte oficial quando Anderson baixar.

## Versionados aqui

- `anexos/` — Anexos A, B, C, I, II, III, IV e V (planilhas, versões 1.00 e 1.01).
- `nt-008-se-cgnfse-danfse-v1.02-20260714.pdf` — NT 008 v1.02 (DANFSe).
- `manual-contribuintes-emissor-publico-api-v1.2-out2025.pdf`
- `manual-contribuintes-decisao-administrativa-judicial.pdf`
- `guia-utilizacao-apis-adn.pdf`
- `nt-009-se-cgnfse-v1.02.pdf` — NT 009 v1.02 (23/10/2026), origem `nfse-nacional/nfse-php@e6d2439`.
- `anexos/ANEXO_I-SEFIN_ADN-DPS_NFSe-SNNFSe-sem-versao.xlsx` — Anexo I sem sufixo de versão, da mesma origem; **versão não identificada**, conferir.

## Só hash (arquivos grandes, não versionados)

Disponíveis no repositório de origem, pasta `doc/`:

- `guia-emissor-publico-nacional-web.pdf` — `85982d1ee76b695abde6511da36a22cd048b984521d25493db3c4783936aa6c1`
- `guia-painel-administrativo-municipal.pdf` — `9420c02fcb972fc5410b7ccf17193451310326175dffe49bfe3c5f663b1251b9`
- `manual-municipios-adn-compartilhamento.pdf` — `1e1463e68aa56dbd94e77c3597059b173b8c0a60b1234b3e8424cdcba033b067`
- `manual-municipios-cnc.pdf` — `378624952822e466edaaebaa5b49c89aff54d36a7a8808f781c991459fa0b449`
- `manual-municipios-emissor-publico.pdf` — `3b5e982be9298ecc72ee254e26eb6824dc13d2e05704a83f01aa7a8fd321916e`
- `municipios-aderentes-20260710.xlsx` — `6743137956551ac9e3bc6850fd3fa0dd26515d61dab3c0f77648b4e820aece3a`

## Links oficiais (gov.br, não acessíveis do ambiente de execução)

- NT 009 v1.02: `https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/rtc/nt-009-se-cgnfse-v1-02.pdf`
- Anexo VI v1.04.02 (NT 009 v1.02): `…/rtc/anexovi-leiautesrn_rtc_ibscbs-v1-04-02-nt009.xlsx`
- Anexo VII v1.03.00: `…/rtc/anexovii-indop_ibscbs_v1-03-00-nt009.xlsx`
- Anexo VIII v1.02.00 (26/10/2026): `…/rtc/anexo_viii-tabela-correlacao-v01-02-00-20261026.xlsx`
- Página de APIs: `https://www.gov.br/nfse/pt-br/biblioteca/documentacao-tecnica/apis-prod-restrita-e-producao`

## Ainda não versionados (o `www.gov.br` é bloqueado no ambiente de execução)

Anexos VI, VII e VIII da NT 009 (planilhas). Nenhum deles bloqueia o código: o XSD 1.02 e a NT 009 já
estão no repositório. Anderson pode baixá-los pelos links acima e colocar em `docs/referencia/oficial/anexos/`.
