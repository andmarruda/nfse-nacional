# ADR-0004: Endpoints e vigências em configuração

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

Em 2026: DANFSe e parâmetros municipais saíram da Sefin para o ADN; a API de DANFSe foi suspensa;
surgiram endpoints v2 convivendo com os v1; a data de desligamento dos v1 ainda não foi
divulgada. Alguns municípios operam emissor próprio no padrão nacional, em URL própria.

## Decisão

- `config/nfse.php` contém o catálogo `sistema → geração → ambiente → base URL` e a tabela de
  vigência `ambiente + geração → leiaute, a partir de quando`.
- O código conhece **operações** (`sefin.emitir`, `adn.distribuicao`) com método e path relativo,
  num `CatalogoDeOperacoes`. A base vem da configuração.
- Há sobreposição por emitente ou por município (URL própria).
- A geração padrão de endpoint é configurável (`NFSE_GERACAO=v1|v2`).

## Consequências

- Mudança de URL ou de data de transição resolve com configuração, sem release.
- O usuário consegue apontar para um emissor municipal compatível sem fork.
- Configuração errada passa a ser um modo de falha. Mitigação: comando `nfse:diagnostico` e FF-12.
