# SPEC-10: DANFSe

Cobre: R-40, R-41.

## Contexto

`[OFICIAL]` A API nacional que gerava o PDF foi suspensa em 03/08/2026 (NT 008 v1.02). Gerar o
DANFSe passou a ser obrigação do sistema emissor, no leiaute nacional único da NT 008. Para o
usuário, "emitir nota" inclui entregar o PDF ao cliente, então o pacote precisa disso para ser
completo.

## Contrato

```php
interface GeradorDanfse {
    public function gerar(Nfse $nota, OpcoesDanfse $opcoes): string;   // bytes do PDF
}
```

`OpcoesDanfse`: `situacao` (para a marca de cancelada ou substituída), `logo` do emitente,
`informacoesAdicionais`.

Drivers (`nfse.danfse.driver`):

| Driver | O que faz |
|---|---|
| `local` (padrão) | Gera a partir do XML, sem rede e sem certificado |
| `adn` | Chama R-40. Desligado por padrão, existe para o caso de a API voltar e para municípios com endpoint próprio. Marcado como suspenso no catálogo |
| classe do usuário | Qualquer implementação do contrato |

## Driver `local`

**A T-070 começa lendo a NT 008 v1.02 inteira** (PDF em gov.br, cópia em
`rafael-negrao/nfse-nacional-service/doc/`) e escrevendo `docs/specs/SPEC-10a-leiaute-danfse.md`
com: blocos, campos e origem de cada um no XML, regras condicionais, dimensões, fontes, QR Code
(conteúdo e posição), marcas-d'água. Esta spec não adianta esses detalhes para não registrar
leiaute de memória.

O que já se sabe e precisa ser respeitado:

- `[CAMPO]` Nota de produção restrita leva a marca "NFS-e SEM VALIDADE JURÍDICA".
- `[CAMPO]` Nota cancelada ou substituída leva marca própria: como o XML não muda (ADR-0006), a
  situação entra por `OpcoesDanfse` ou é consultada.
- `[OFICIAL]` As linhas de PIS/COFINS de apuração própria só são impressas para competência até o
  fim de 2026.
- `[OFICIAL]` A NT 008 anuncia nota técnica futura para os novos fatos geradores de IBS/CBS: o
  leiaute do DANFSe vai mudar. Tratar o desenho como versão (`LeiauteDanfse`), igual ao XML.

Motor de PDF: decisão da T-070, registrada no ADR-0011. Critérios: PHP puro (sem binário
externo), posicionamento preciso, fonte embutida com licença livre, QR Code, tamanho de arquivo.
Candidatos a avaliar: mPDF, TCPDF/tc-lib-pdf, dompdf. A dependência escolhida entra como
`suggest` no Composer; sem ela, `Nfse::danfse()` lança erro dizendo o que instalar.

## API

```php
Nfse::danfse($nota)->pdf();
Nfse::danfse($chave)->salvar($caminho);        // busca o XML localmente ou na Sefin
Nfse::danfse($xml)->comSituacao(Situacao::Cancelada)->resposta('nota.pdf');
```

## Critérios de aceite

- Para cada fixture de NFS-e: gera PDF sem erro; teste extrai o texto do PDF e confere os campos
  principais (número, chave, prestador, tomador, valores).
- Comparação visual com um DANFSe oficial de referência feita uma vez por leiaute e registrada
  em `docs/specs/SPEC-10a` (imagens lado a lado).
- XML que não é NFS-e → `ErroDeValidacao`.
- Marcas de produção restrita e de cancelada aparecem quando devem.
