# M6: Integração com Laravel

## T-060: ServiceProvider, gerente e fachada

**Ler:** SPEC-11 (provider, fachada), SPEC-01, SPEC-02.

**Entregas**

- `NfseServiceProvider` completo: ligações por configuração, publicação de `config`.
- `GerenteNfse` imutável com contexto (emitente, ambiente, geração) e os métodos da SPEC-01 que
  já têm caso de uso. Os que ainda não têm ficam fora (não deixar método que lança "não
  implementado").
- Fachada `Nfse`, helper `nfse()`.
- `Laravel\DespachanteDeEventos`: adapta o contrato `Despachante` ao `Dispatcher` do Laravel.
- Atalho `Dps::nova()` em `Andmarruda\NfseNacional\Dps` (alias da classe de domínio).
- Comando `nfse:instalar`.

**Aceite**

- Testbench: configurar por `.env`, resolver a fachada, emitir contra transporte falso injetado.
- Dois contextos em sequência (emitentes diferentes) não compartilham certificado nem cliente.
- Funciona com `config:cache`.

---

## T-061: `Nfse::fake()`

**Ler:** SPEC-11 (`fake`), SPEC-01 (testes do usuário).

**Entregas**

- `Laravel\Testing\NfseFalso`: transporte em memória com respostas plausíveis por operação,
  roteiro (`rejeitarEmissao`, `falharTransporte`, `responderCom`, `distribuir`) e asserções.
- Gerador de NFS-e sintética a partir da DPS recebida (chave bem formada, `nNFSe` sequencial),
  válida no XSD do leiaute em uso.
- Certificado de teste embutido no modo fake (gerado em memória; nunca arquivo versionado).

**Aceite**

- Os exemplos de teste da SPEC-01 passam.
- DPS inválida falha mesmo com `fake()` (XSD roda).
- `assertNadaEnviado` falha depois de uma emissão.
- Nenhuma conexão de rede é aberta com `fake()` (transporte real substituído; teste garante).

---

## T-062: Persistência

**Ler:** SPEC-11 (persistência), ADR-0007, ADR-0008.

**Entregas**

- Migrations publicáveis das seis tabelas; modelos Eloquent substituíveis por configuração.
- Drivers de banco: `SequenciaDeDps`, `RegistroDeTentativas`, `CursorNsu`,
  `RepositorioDeEmitentes` (PFX e senha cifrados com `Crypt`).
- Ouvintes que gravam nota, evento e situação a partir dos eventos de domínio.
- Opção de XML em disco (`Storage`).
- Trait `TemNotasFiscais`.

**Aceite**

- Migrations e testes em SQLite, MySQL e PostgreSQL no CI.
- Sequência com concorrência real (dois processos) não repete número.
- Com persistência desligada, nenhuma consulta ao banco acontece.
- PFX nunca fica em texto claro no banco; modelos escondem os campos em `toArray()`.

---

## T-063: Jobs, eventos e comandos

**Ler:** SPEC-11 (jobs, comandos, eventos), SPEC-08 (comando de sincronização), ADR-0007.

**Entregas**

- Jobs: `EmitirNfseJob`, `RegistrarEventoJob`, `SincronizarDfeJob`, `ReconciliarEmissoesJob`.
- Comandos: `nfse:diagnostico`, `nfse:sincronizar`, `nfse:reconciliar`, `nfse:consultar`,
  `nfse:leiaute`, `nfse:certificados`.
- Eventos Laravel da SPEC-01 e ouvinte opcional de log.

**Aceite**

- `RejeicaoFiscal` não reenfileira; `PodeRepetir` reenfileira com espera.
- Jobs serializados não contêm certificado, senha nem XML com dados pessoais além do necessário.
- `nfse:diagnostico`: saída e código de retorno para certificado válido, expirado e senha errada.
- `ReconciliarEmissoesJob` resolve tentativa `incerta` nos dois sentidos (nota existe, não existe).

---

## T-064: Aceitação da SPEC-01 e congelamento da API (FF-07)

**Ler:** SPEC-01 inteira.

**Entregas**

- `tests/Aceitacao/`: cada bloco de código da SPEC-01 como teste, com `fake()`.
- Completar no `GerenteNfse` o que faltar para a SPEC-01 fechar.
- FF-07: script que extrai as assinaturas públicas de `Facades\Nfse`, `GerenteNfse`, `Dps`,
  contratos e DTOs para `docs/referencia/api-publica.txt`; o CI falha se o arquivo gerado
  diferir do versionado.
- Se algum exemplo da SPEC-01 tiver ficado diferente por um bom motivo, atualizar a spec no
  mesmo PR, explicando.

**Aceite:** critérios 1 a 4 da SPEC-01; FF-07 verde.
