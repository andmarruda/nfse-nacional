# M0: Fundação

## T-001: Esqueleto do pacote e CI

**Ler:** `arquitetura/visao-geral.md`, SPEC-11 (compatibilidade), FF-10, FF-11, decisões D-1 a D-3.

**Entregas**

- `composer.json`: nome, licença, PSR-4 `Andmarruda\NfseNacional\` → `src/`, extensões
  (`openssl`, `dom`, `libxml`, `zlib`, `bcmath`, `curl`), `illuminate/support|http|contracts`
  nas versões suportadas, `guzzlehttp/guzzle`. Dev: Pest, Orchestra Testbench, PHPStan
  (Larastan), Pint. `extra.laravel.providers` e alias `Nfse`.
- Conferir no Packagist e no site do Laravel quais versões têm suporte hoje e fixar a matriz.
- Pastas de `arquitetura/visao-geral.md` com `.gitkeep`.
- `ServiceProvider` vazio que carrega; um teste Testbench provando isso.
- Scripts: `composer test`, `composer analisar`, `composer formatar`, `composer verificar` (tudo).
- `phpstan.neon` no nível máximo; `pint.json`; `.editorconfig`; `.gitattributes` com
  `export-ignore` para `docs/`, `tests/`, `tools/`; `.gitignore`.
- GitHub Actions: matriz PHP × Laravel, roda `composer verificar`; cobertura com limite de 90%
  em `src/Dominio` e `src/Aplicacao` (o limite passa a valer quando houver código lá).
- `LICENSE`, `CHANGELOG.md` (Keep a Changelog), `README.md` com aviso "em desenvolvimento".

**Aceite**

- `composer verificar` passa local e no CI em toda a matriz.
- `composer validate --strict` passa.
- `composer archive` não inclui `docs/`, `tests/` nem `tools/`.

---

## T-002: Artefatos oficiais

**Quem:** Anderson baixa (o terminal das sessões de IA pode não alcançar gov.br; os Swaggers
exigem certificado). O executor organiza no repositório.

**Baixar de gov.br/nfse → Biblioteca → Documentação técnica**

1. Pacote XSD **1.02** (NT 009 em produção) e, se ainda houver diferença, o de produção restrita.
2. Pacote XSD 1.01 (09/02/2026, republicado em 27/07/2026).
3. Anexos A, B, C, I, II (planilhas) nas versões atuais; Anexos VI e VII da NT 009.
4. NT 008 v1.02 (DANFSe) e NT 009 v1.02 (PDF).
5. Manual de integração e "Manual Contribuintes, decisão administrativa/judicial".
6. Com certificado no navegador, salvar o JSON dos Swaggers: Sefin v1 e **v2**, ADN v2,
   ADN Contribuintes, Parametrização, e (se tiver acesso) ADN Municípios, CNC Município,
   CNC Consulta. Anotar a URL de onde cada JSON foi servido.
7. Conferir a página "Atualizações e Implantações": data de desligamento dos endpoints v1 e
   situação do release 4.

**Entregas do executor**

- XSD em `resources/xsd/<pacote>/` com `PROCEDENCIA.md` (SPEC-04).
- Swaggers em `docs/referencia/openapi/`, atualizando o README de lá.
- PDFs e planilhas **não** entram no pacote: ficam em `docs/referencia/oficial/` (ignorado no
  `composer archive`). Conferir tamanho antes de versionar; acima de alguns MB, guardar só o link
  e o hash.
- Atualizar `pesquisa/inventario-api.md`: bases v2, diferenças de path, tudo que estava
  `[VERIFICAR]` e ficou respondido.

**Enquanto não chega:** usar como origem provisória as cópias em
`rafael-negrao/nfse-nacional-service` (`doc/schemas-oficiais`, `doc/anexos`, `doc/*.pdf`),
registrando isso na procedência. Isso destrava tudo menos a T-028.

**Aceite:** FF-01 roda contra os Swaggers novos e o diff em relação aos snapshots atuais está
descrito no PR.

---

## T-003: Roteiro de validação em produção restrita

**Depende de:** certificado A1 de teste (decisão D-5). É uma tarefa contínua: cada marco
acrescenta casos.

**Entregas**

- `tests/Integracao/` com grupo Pest `integracao`, fora do CI. Certificado por
  `NFSE_TESTE_PFX_BASE64` e `NFSE_TESTE_SENHA`. Sempre `producao_restrita`; a suíte se recusa a
  rodar em produção.
- `docs/pesquisa/validacao-producao-restrita.md`: tabela com cada item `[VERIFICAR]` e `[CAMPO]`
  de `inventario-api.md` e `armadilhas.md`, o experimento que o confirma, a data e o resultado.

**Primeiros experimentos**

1. Handshake mTLS com Sefin e ADN; HTTP/2 é mesmo recusado? (A-01)
2. Base correta da Sefin em produção restrita (`/SefinNacional` ou `/API/SefinNacional`).
3. Algoritmos de assinatura aceitos (alimenta a T-012).
4. `GET /nfse/{chave}/eventos` e `/eventos/{tipo}` existem? (R-07, R-08)
5. NSU da distribuição: inclusivo ou exclusivo; efeito do parâmetro `lote`.
6. Formato de `competencia` nos parâmetros municipais.
7. Intervalo real que dispara 429 no ADN.

**Aceite:** documento criado; cada experimento executado tem resultado registrado e o item de
origem atualizado.

---

## T-004: Testes de arquitetura (FF-02)

**Ler:** ADR-0001, `fitness-functions.md`.

**Entregas**

- `tests/Arquitetura/CamadasTest.php` com `arch()` do Pest:
  - `Dominio` só usa PHP, extensões e a si mesmo;
  - `Aplicacao` usa `Dominio`;
  - `Infra` usa `Dominio` e `Aplicacao` (e bibliotecas);
  - só `Laravel` usa `Illuminate\Support\Facades`, helpers globais do Laravel e `config()`;
  - `Municipio` não é usado pelo núcleo;
  - classes de `Dominio` são `final` ou `abstract`; objetos de valor são `readonly`.
- Proibir `dd`, `dump`, `var_dump`, `die` em `src/`.

**Aceite:** os testes passam com as pastas vazias e falham ao criar, de propósito, uma classe em
`Dominio` que importa `Illuminate` (provar no PR, sem deixar a classe).

---

## T-005: Configuração, ambientes e catálogo de operações (FF-01)

**Ler:** SPEC-02, ADR-0004, `pesquisa/inventario-api.md`, `referencia/openapi/README.md`.

**Entregas**

- `config/nfse.php` completo na forma da SPEC-02.
- `Dominio\Enums\Ambiente`.
- `Dominio\Operacao` (enum) + `CatalogoDeOperacoes`: **todas** as operações do inventário, de
  R-01 a R-54, com sistema, método, path, papel e situação (`ativa`, `suspensa`, `planejada`,
  `documentada_inexistente`).
- `ResolvedorDeEndpoint` com sobreposição por emitente e por município.
- `tests/Fitness/CoberturaDaApiTest.php` (FF-01): lê cada JSON de `docs/referencia/openapi`,
  normaliza paths (nomes de parâmetro não importam; caixa do path importa) e exige que cada par
  método + path esteja no catálogo ou em `exclusoes()` com motivo. O teste também falha se o
  catálogo tiver operação `ativa` de um sistema com Swagger capturado que **não** exista no
  Swagger, salvo se marcada como `documentada_inexistente`.

**Aceite**

- FF-01 verde.
- Testes da SPEC-02 (troca de base por configuração; sobreposição por município; base nula
  lança `EndpointIndisponivel`).
- A mensagem de falha da FF-01 lista os pares faltantes de forma legível.
