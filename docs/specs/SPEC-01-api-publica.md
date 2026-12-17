# SPEC-01: API pública

Define o que o usuário do pacote escreve. É a spec que mede "simples de usar": tudo abaixo precisa
funcionar com `composer require`, três variáveis no `.env` e nenhuma classe criada pelo usuário.

## Instalação e configuração mínima

```bash
composer require andmarruda/nfse-nacional
php artisan nfse:instalar        # publica config; pergunta se quer as migrations
```

```dotenv
NFSE_AMBIENTE=producao_restrita          # ou producao
NFSE_CERTIFICADO=storage/app/certs/empresa.pfx
NFSE_CERTIFICADO_SENHA=...
NFSE_MUNICIPIO=3543402                   # código IBGE do emitente
```

O CNPJ do emitente é lido do certificado.

## Emitir

```php
use Andmarruda\NfseNacional\Facades\Nfse;
use Andmarruda\NfseNacional\Dps;

$nota = Nfse::emitir(
    Dps::nova()
        ->servico('010401', 'Desenvolvimento de sistema sob encomenda')
        ->tomador(cnpj: '12345678000195', nome: 'Cliente Ltda', email: 'fiscal@cliente.com')
        ->valor('1500.00')
        ->simplesNacional()
);

$nota->chave;      // ChaveAcesso (string de 50)
$nota->numero;     // nNFSe
$nota->xml;        // XML autorizado: é o documento fiscal
$nota->alertas;    // avisos da Sefin
```

O que o pacote preenche sozinho quando o usuário não informa: ambiente, série e número (pela
sequência), `dhEmi`, competência (hoje, em Brasília), `tpEmit` (prestador), `cLocEmi` e local da
prestação (município do emitente), `verAplic`, regime tributário padrão do emitente.

Tudo pode ser informado: `->serie('2')->numero(981)->competencia('2026-12-01')`,
`->prestadoEm('3550308')`, `->intermediario(...)`, `->issRetido(...)`, `->ibsCbs(fn ($g) => ...)`.

Qualquer campo do leiaute sem método próprio: `->campo('serv.comExt.vFatura', '1000.00')`.

## Consultar

```php
Nfse::consultar($chave);              // Nfse
Nfse::consultarPorDps($idDps);        // ResultadoConsultaDps { gerada, chave? }
Nfse::existeDps($idDps);              // bool (HEAD)
Nfse::situacao($chave);               // Situacao
Nfse::eventos($chave);                // Collection<Evento>
Nfse::evento($chave, TipoEvento::Cancelamento, sequencial: 1);
```

## Cancelar, substituir, manifestar

```php
Nfse::cancelar($chave, MotivoCancelamento::ErroNaEmissao, 'Valor do serviço informado errado');
Nfse::solicitarAnaliseDeCancelamento($chave, MotivoCancelamento::ServicoNaoPrestado, '...');
Nfse::substituir($chave, MotivoSubstituicao::Outros, $novaDps, 'Correção do valor');

Nfse::manifestar($chave)->confirmarComoTomador();
Nfse::manifestar($chave)->rejeitarComoTomador(MotivoRejeicao::Duplicidade, '...');
```

## Distribuição (notas emitidas e recebidas)

```php
Nfse::distribuicao()->cadaDocumento(function (DocumentoDistribuido $doc) {
    // NFS-e e eventos, em ordem de NSU; o cursor é salvo pelo pacote
});
```

Ou agendado: `Schedule::command('nfse:sincronizar')->everyTenMinutes();` e ouvir os eventos
`NfseRecebida`, `EventoRecebido`.

## Parâmetros municipais

```php
Nfse::municipio('3550308')->convenio();
Nfse::municipio('3550308')->aliquota('010401001', competencia: '2026-12');
Nfse::municipio('3550308')->historicoDeAliquotas('010401001');
Nfse::municipio('3550308')->regimesEspeciais('010401001', '2026-12');
Nfse::municipio('3550308')->retencoes('2026-12');
Nfse::municipio('3550308')->beneficio($numero, '2026-12');
```

## DANFSe

```php
Nfse::danfse($nota)->pdf();                 // string binária
Nfse::danfse($chaveOuXml)->salvar($caminho);
return Nfse::danfse($nota)->resposta();     // Response para download
```

## Outro emitente, outro ambiente, outra geração

```php
Nfse::emitente($outroCnpj)->emitir($dps);
Nfse::ambiente(Ambiente::Producao)->consultar($chave);
Nfse::geracao('v2')->emitir($dps);
```

## Testes do usuário

```php
Nfse::fake();                                   // nada sai para a rede
Nfse::fake()->rejeitarEmissao('E0625');         // simula rejeição
// ... código da aplicação ...
Nfse::assertEmitida(fn (Dps $dps) => $dps->valor()->igual('1500.00'));
Nfse::assertCancelada($chave);
Nfse::assertNadaEnviado();
```

## Eventos do Laravel

`NfseEmitida`, `EmissaoRejeitada`, `EventoRegistrado`, `NfseCancelada`, `NfseSubstituida`,
`NfseRecebida`, `EventoRecebido`, `RequisicaoEnviada` (para auditoria e log).

## Erros

Ver SPEC-12. Regra para o usuário: `RejeicaoFiscal` = corrigir o documento; `FalhaDeTransporte`
e `LimiteDeRequisicoes` = tentar depois; `ErroDeValidacao` = nada foi enviado.

## Critérios de aceite da spec

1. Os exemplos deste arquivo existem como testes de aceitação (`tests/Aceitacao/`) usando
   `Nfse::fake()` e passam sem alteração de sintaxe.
2. Emissão do caso mais comum (Simples Nacional, tomador PJ, um serviço) cabe em até 8 linhas.
3. Nenhum exemplo exige que o usuário conheça XML, GZip, Base64 ou assinatura.
4. Todo recurso de `docs/pesquisa/inventario-api.md` do papel de contribuinte é alcançável a
   partir da fachada `Nfse`.
