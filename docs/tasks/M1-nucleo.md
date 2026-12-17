# M1: Núcleo

## T-015: Hierarquia de erros

**Ler:** SPEC-12.

**Entregas:** todas as exceções da SPEC-12 em `Dominio\Erros`, interfaces `PodeRepetir` e
`NadaFoiEnviado`, `Apontamento`, `contexto()` com Id de correlação.

**Aceite:** teste por classe (herança, interfaces, dados expostos); `RejeicaoFiscal` com três
apontamentos expõe os três e monta a mensagem.

---

## T-010: Objetos de valor (FF-08)

**Ler:** SPEC-05 (tabela de identificadores, linhas `Cnpj` em diante), ADR-0005.

**Entregas**

- `Dinheiro`, `Aliquota` (`brick/math`; `de(string)`, `deCentavos(int)`, soma, subtração,
  multiplicação por alíquota, comparação, `formatar(casas)`).
- `Cnpj` com suporte alfanumérico e DV; `Cpf`; `raiz()`, `formatado()`, `ehAlfanumerico()`.
- `CodigoMunicipio`, `Competencia`, `Inscricao` (união CNPJ/CPF com o código de tipo usado nos
  identificadores: 1 = CPF, 2 = CNPJ).
- Regra de arquitetura FF-08: nenhum `float` em assinatura pública de `src/`.

**Aceite**

- Tabelas de teste: válidos, inválidos, limites (15 inteiros + 2 decimais), arredondamento.
- CNPJ alfanumérico validado com exemplos da documentação da Receita Federal (buscar a nota
  técnica do CNPJ alfanumérico e citar a fonte no teste).
- FF-08 verde.

---

## T-013: Codec e leitura segura de XML

**Ler:** SPEC-03 (codec, leitura segura).

**Entregas:** `Codec` (GZip + Base64, limite de tamanho); `LeitorXml` que carrega com
`LIBXML_NONET`, sem entidades externas, rejeitando `DOCTYPE`.

**Aceite:** ida-e-volta; Base64 inválido, GZip corrompido e estouro de limite geram
`RespostaInesperada`; XML com `DOCTYPE` ou entidade externa é rejeitado.

---

## T-011: Certificado e emitentes por configuração (FF-09)

**Ler:** SPEC-03 (certificado), ADR-0008.

**Entregas**

- `Dominio\Certificado` (de PFX e de PEM), extração do titular (CNPJ/CPF) dos campos ICP-Brasil
  do certificado (OID no subjectAltName e, como reserva, o CN no formato `NOME:DOCUMENTO`).
- `Dominio\Emitente`; contrato `RepositorioDeEmitentes`; driver `config`.
- Gerador de certificado autoassinado **para testes** (`tests/Apoio/CertificadoDeTeste`), que
  imita os campos ICP-Brasil. Nenhum PFX versionado.
- Tratamento de PFX legado no OpenSSL 3 com mensagem orientando a reexportação.

**Aceite**

- Leitura de PFX e PEM; senha errada; expirado; sem chave privada; titular CNPJ e CPF.
- FF-09: teste que força cada exceção e procura senha, `BEGIN PRIVATE KEY` e os bytes do PFX em
  `getMessage()`, `__toString()`, `print_r`, `json_encode` e `var_export`.

---

## T-012: Assinador XMLDSIG e ADR-0010

**Ler:** SPEC-03 (assinatura), `pesquisa/armadilhas.md` (seção assinatura), resultado da T-003
se já existir.

**Passo 1, pesquisa:** determinar digest, algoritmo de assinatura, canonicalização e transforms
exigidos. Fontes, em ordem: manual de integração oficial; XML de NFS-e real assinado pela Sefin
(o que ela própria usa); teste em produção restrita. Registrar em `docs/adr/0010-…md`, incluindo
o que ficou sem confirmação.

**Entregas**

- Contrato `Assinador`; implementação com `ext-openssl` + DOM, algoritmos parametrizados.
- `verificar()`.
- Sem dependência externa se for viável em poucas centenas de linhas; caso contrário, avaliar
  `robrichards/xmlseclibs` e registrar a escolha no ADR.

**Aceite:** critérios de assinatura da SPEC-03; XML assinado não tem prefixo de namespace nos
elementos do documento; a assinatura de um XML de NFS-e real (fixture anonimizada **não serve**:
anonimizar quebra a assinatura; usar XML sintético assinado pelo certificado de teste) verifica.

---

## T-014: Transporte mTLS e decoradores

**Ler:** SPEC-03 (transporte), SPEC-12 (regras de repetição), A-01 a A-04.

**Entregas**

- `Requisicao`, `Resposta`, contrato `Transporte`.
- `TransporteGuzzle`: mTLS, HTTP/1.1, verificação de servidor sempre ligada, `ca_bundle`,
  timeouts, arquivo temporário 0600 removido em `finally` (ou BLOB do cURL quando disponível).
- `ComLimiteDeTaxa` (contrato de relógio e de armazenamento para testar sem `sleep`).
- `ComNovaTentativa`, obedecendo à marca "segura para repetir" da `Operacao`.
- Contrato `Despachante` e evento de domínio `RequisicaoEnviada`.
- Tradução de status HTTP para exceções genéricas (429, 5xx, rede). O mapeamento por operação
  fica nos clientes (M3, M5).

**Aceite**

- Testes com `MockHandler`: sucesso, 4xx JSON, 429 HTML, 5xx, timeout, corpo `text/plain` com JSON.
- Teste contra servidor mTLS local (`php -S` não faz mTLS: usar `openssl s_server` iniciado pelo
  teste, marcado para pular quando o binário não existir).
- Nunca há repetição automática para operação não segura.
- Arquivo temporário não existe depois da chamada, inclusive quando ela lança.
