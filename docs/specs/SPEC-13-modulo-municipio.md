# SPEC-13: Módulo Município

Cobre: R-36 a R-38, R-50 a R-54, E-04, E-05, E-13 a E-16. ADR-0009.

Experimental. Exige e-CNPJ do município e autorização do Comitê Gestor. Não bloqueia a versão 1.0.

## Pré-requisito (T-090)

Capturar com certificado os Swaggers que faltam (ADN Municípios, CNC Município, CNC Consulta) e
ler os manuais "Municípios, APIs ADN", "Municípios, CNC" e "Municípios, Emissor Público", mais os
Anexos III (CNC), IV (ADN) e V (Painel). Com isso, **reescrever esta spec** com os contratos
exatos. O que segue é o esqueleto.

## Fachada

`NfseMunicipio`, registrada só com `nfse.municipio.habilitado = true`.

```php
NfseMunicipio::compartilhar([$xmlNfse1, $xmlEvento2]);      // R-50
NfseMunicipio::distribuicao()->cadaDocumento(...);          // R-51, R-52
NfseMunicipio::cnc()->enviar($cadastro);                    // R-53
NfseMunicipio::parametros()->beneficiarios($idManut, $param);        // R-36
NfseMunicipio::parametros()->regimesEspeciais($idManut, $param);     // R-37
NfseMunicipio::parametros()->retencoes($idManut, $param);            // R-38
NfseMunicipio::eventos($chave)->cancelarPorOficio(...);     // E-14
NfseMunicipio::eventos($chave)->bloquear(...);              // E-15
NfseMunicipio::eventos($chave)->desbloquear(...);           // E-16
NfseMunicipio::eventos($chave)->deferirCancelamento(...);   // E-04
NfseMunicipio::eventos($chave)->indeferirCancelamento(...); // E-05
NfseMunicipio::eventos($chave)->anularRejeicao(...);        // E-13
```

## Contratos conhecidos (dos Swaggers capturados)

- R-50 `POST /DFe`: `{LoteXmlGZipB64: string[]}` → 201 `{Lote[{ChaveAcesso, NsuRecepcao,
  StatusProcessamento, Alertas, Erros}], TipoAmbiente, VersaoAplicativo, DataHoraProcessamento}`.
  Processamento por documento: o lote pode ter sucesso parcial.
- R-53 `POST /CNC`: corpo JSON com XML do CNC (leiaute `CNC_v1.00.xsd`) → `{ChaveMovimentacao,
  StatusProcessamento (PROCESSADO_COM_SUCESSO | PROCESSADO_COM_ERROS | FALHA_NO_PROCESSAMENTO),
  Alertas, Erros}`.
- R-36 a R-38: `{tipoAmbiente, paramXmlGZipB64}` → 200.

## Reuso

Domínio, transporte, assinatura, codec, leiautes e erros são os do núcleo. Eventos de município
são novas classes de `PedidoEvento` com `CPFAgTrib` e os campos do inventário.

## Critérios de aceite

- Todas as operações de município do catálogo saem de "planejada" para "ativa" (FF-01).
- Pedidos de evento de município validam no XSD (FF-03) e a FF-04 continua passando.
- XML de CNC valida em `CNC_v1.00.xsd`.
- Documentação marca o módulo como experimental e lista o que foi e o que não foi exercitado
  contra ambiente real.
