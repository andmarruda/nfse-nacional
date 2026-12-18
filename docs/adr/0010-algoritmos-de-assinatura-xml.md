# ADR-0010: Algoritmos de assinatura XML

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

A SPEC-03 deixou `[VERIFICAR]`: as implementações divergem entre RSA-SHA1 e RSA-SHA256. Os
manuais oficiais em `docs/referencia/oficial` não especificam digest, assinatura nem
canonicalização (busca por `sha1`, `sha256`, `c14n`, `canonic` nos PDFs: sem ocorrência). Evidências
usadas, por ordem de peso:

1. **NFS-e real assinada pela Sefin** (amostra de `nfse-php`, não versionada por conter dados
   pessoais): `rsa-sha256`, digest `xmlenc#sha256`, canonicalização `xml-exc-c14n#WithComments`,
   transforms `enveloped-signature` + `xml-exc-c14n#WithComments`, `<Signature>` sem prefixo,
   irmã posterior de `infNFSe`. O `verificar()` deste pacote fecha essa assinatura. `[CAMPO]`
2. **XMLs reais de prefeitura/Emissor** (NFS-e e eventos): `rsa-sha1`, digest `sha1`, `REC-xml-c14n`,
   mesmos transforms. O `verificar()` fecha essas também. `[CAMPO]`
3. **DPS assinada com `rsa-sha1` + C14N aceita pela Sefin em produção restrita**, e cancelamento
   validado (registro do projeto `nfse-nacional-service`, 27/10/2026). `[CAMPO]`
   Não há registro equivalente de DPS enviada com SHA-256.

## Decisão

- Contrato `Assinador` no domínio; implementação `AssinadorXmlDsig` com `ext-openssl` + DOM, sem
  dependência externa (~400 linhas). `xmlseclibs` não foi necessário.
- Algoritmos parametrizados por `AlgoritmosDeAssinatura`, com perfis nomeados em `nfse.assinatura.perfil`:
  - `sha1` (**padrão**): RSA-SHA1, digest SHA-1, C14N 1.0. É o único perfil com aceitação da Sefin
    comprovada para **DPS enviada**.
  - `sha256`: RSA-SHA256, digest SHA-256, C14N 1.0.
  - `sha256-exc`: o que a Sefin usa para assinar a NFS-e que devolve.
- `verificar()` aceita qualquer combinação da lista fechada acima, para ler NFS-e da Sefin e de
  prefeituras. Rejeita algoritmo fora da lista, referência que não seja `#Id` do próprio
  documento, transform fora da lista, `Id` duplicado (proteção contra signature wrapping), e
  `DOCTYPE`.
- `verificar()` confere integridade contra o certificado embutido no `KeyInfo`. **Não** valida
  cadeia ICP-Brasil nem revogação: isso diz quem assinou, não que a assinatura é confiável.
- Antes de assinar: certificado válido e com Autenticação do Cliente, XML sem prefixo de namespace
  (A-15), `Id` único e não-raiz. A saída é o elemento raiz sem declaração `<?xml?>`.

## Pendências `[VERIFICAR]`

- Se a Sefin aceita DPS/evento em `sha256` ou `sha256-exc`: provável (ela própria os usa), mas sem
  prova de envio. Validar na T-003 (produção restrita) e, se aceitar, avaliar trocar o padrão,
  em novo ADR. Até lá, quem exigir SHA-256 liga por configuração.
- SHA-1 está obsoleto em geral; o padrão é pelo que comprovadamente passa, não por preferência.

## Consequências

- Troca de algoritmo é configuração, não código.
- O pacote lê e confere a assinatura da Sefin sem biblioteca externa.
