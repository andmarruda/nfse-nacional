# SPEC-03: Certificado, transporte mTLS, assinatura e codec

Cobre: `inventario-api.md` seção 1; armadilhas A-01 a A-05, A-15; ADR-0008; FF-09.

## Certificado

`Certificado` (domínio) é criado de bytes PKCS#12 + senha, ou de PEM (certificado + chave).

- Expõe: titular (CNPJ ou CPF extraído do certificado, inclusive CNPJ alfanumérico), validade,
  cadeia, `expirado()`, `venceEmDias()`.
- Nunca expõe senha nem chave em `__toString`, `__debugInfo`, `jsonSerialize` ou mensagem de
  exceção. Parâmetros de senha levam `#[\SensitiveParameter]`.
- Leitura de PFX: `openssl_pkcs12_read`. PFX legado (RC2-40) falha no OpenSSL 3: detectar e
  lançar `CertificadoInvalido` explicando como reexportar. `[VERIFICAR]` se vale oferecer
  conversão via provedor legacy.
- Certificado expirado ou sem "Autenticação do Cliente" falha **antes** de qualquer requisição.

Contratos: `RepositorioDeEmitentes` (ADR-0008). Drivers `config` e `eloquent`.

## Transporte

Contrato do domínio:

```php
interface Transporte {
    public function enviar(Requisicao $r, Certificado $c): Resposta;
}
```

`Requisicao`: método, URL, cabeçalhos, corpo JSON opcional. `Resposta`: status, cabeçalhos, corpo
bruto. Sem tipos do Guzzle ou do Laravel nas assinaturas.

Adaptador padrão sobre Guzzle (o mesmo do `Http` do Laravel), com:

1. **mTLS** com o certificado do emitente (opções `cert` e `ssl_key`; PEM em arquivo temporário
   0600 apagado ao final, ou `CURLOPT_SSLCERT_BLOB` quando disponível).
2. **HTTP/1.1 forçado** (A-01).
3. Verificação de servidor ligada sempre. `ca_bundle` configurável (A-03). Não existe opção para
   desligar a verificação.
4. Timeouts da configuração.
5. `Accept: application/json`; corpo lido como JSON mesmo com `Content-Type: text/plain` (ADN).
6. Evento `RequisicaoEnviada` com método, URL, status, duração e Id de correlação. Corpo só entra
   se `nfse.http.registrar_corpo = true`.

Decoradores (cada um é um `Transporte` que embrulha outro):

- `ComLimiteDeTaxa`: intervalo mínimo por host (A-04), usando o cache do Laravel para valer entre
  processos.
- `ComNovaTentativa`: repete só em erro de conexão e 502/503/504, só para operações marcadas
  como seguras no catálogo (GET, HEAD). **Nunca repete `POST` sozinho** (ADR-0007).

## Codec

`Codec::compactar(string $xml): string` (GZip + Base64) e `::descompactar()`. Limite de tamanho
descompactado configurável, para não estourar memória com resposta maliciosa ou corrompida.

## Assinatura

Contrato:

```php
interface Assinador {
    public function assinar(string $xml, string $idDoElemento, Certificado $c): string;
    public function verificar(string $xml): ResultadoDaVerificacao;
}
```

- XMLDSIG enveloped, referência ao atributo `Id` de `infDPS` (DPS), `infPedReg` (evento) ou
  `infNFSe` (decisão judicial).
- Sem prefixo de namespace no XML (A-15), sem declaração de entidade, sem `DOCTYPE`.
- `[VERIFICAR]` Algoritmos de digest, assinatura e canonicalização: as referências divergem entre
  SHA-1 e SHA-256. A T-012 decide com base no manual de integração e em teste na produção
  restrita, e registra no ADR-0010. Implementar com os algoritmos parametrizados.
- `verificar()` é usado nos testes e ao ler NFS-e recebida (confere que a assinatura da Sefin
  fecha), ligado por configuração.

## Leitura segura de XML

Todo XML vindo de fora é lido com entidades externas desligadas e rede desligada
(`LIBXML_NONET`), rejeitando `DOCTYPE`.

## Critérios de aceite

- Testes com certificado autoassinado gerado na própria suíte (nunca certificado real no
  repositório): leitura, expiração, extração de CNPJ e CPF.
- FF-09: provocar cada exceção desta spec e verificar que senha, PEM e PFX não aparecem.
- Teste de transporte contra servidor mTLS local (ou `MockHandler`) cobrindo: sucesso, 4xx com
  JSON, 429 com HTML, 5xx, timeout.
- `assinar()` seguido de `verificar()` fecha; alterar um caractere do conteúdo assinado faz
  `verificar()` falhar.
- XML com `DOCTYPE` é rejeitado.
