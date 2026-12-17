# ADR-0008: Vários emitentes e certificados por contrato

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

O caso simples é uma empresa com um certificado no `.env`. O caso real de quem constrói ERP ou
SaaS é dezenas de CNPJs, cada um com seu A1, guardado em banco ou cofre. O certificado é a
identidade na conexão mTLS **e** na assinatura do XML.

## Decisão

- Contrato `RepositorioDeEmitentes`: dado um identificador (CNPJ/CPF ou chave livre), devolve
  `Emitente` com dados fiscais padrão e um `Certificado`.
- Implementações inclusas: `config` (um ou mais emitentes em `config/nfse.php`) e `eloquent`
  (tabela com PFX cifrado pelo `Crypt` do Laravel).
- `Nfse::emitir()` usa o emitente padrão. `Nfse::emitente($cnpj)->emitir()` escolhe outro.
- O pacote nunca decide de onde vêm os bytes do PFX fora dessas implementações, e nunca grava PFX
  ou chave em disco de forma permanente. Arquivos temporários exigidos pelo cURL ficam com
  permissão 0600 e são apagados ao fim da requisição.

## Consequências

- Mesmo código serve do script de uma empresa ao SaaS com cofre.
- Conexões são por certificado: o cliente HTTP é criado por emitente e reaproveitado na requisição.
