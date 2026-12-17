# Arquitetura

## O problema que a arquitetura resolve

Em 2026 a NFS-e Nacional teve três leiautes de DPS, mudou a formação da chave, suspendeu uma API
inteira (DANFSe) e abriu uma segunda geração de endpoints (v2) que convive com a primeira. Um
pacote que codifica "o leiaute" e "a URL" quebra a cada nota técnica.

Por isso o desenho parte de uma pergunta: **o que muda, e com que frequência?**

| Coisa | Muda | Tratamento |
|---|---|---|
| URLs, bases, versão de endpoint | Algumas vezes por ano | **Dado**, não código: catálogo de endpoints em configuração |
| Leiaute do XML (ordem, campos, grupos) | Algumas vezes por ano | **Dado + estratégia**: metadados gerados do XSD, um `Leiaute` por versão |
| Qual leiaute vale em qual ambiente e data | Em toda transição | **Regra isolada**: `ResolvedorDeLeiaute` |
| Tabelas de domínio (serviços, municípios, cIndOp) | Algumas vezes por ano | **Dado** versionado, atualizável por comando |
| Regras de negócio (Exxxx) | Sempre | Validar o mínimo local; traduzir o erro do fisco |
| Mecânica: mTLS, GZip, Base64, XMLDSIG | Quase nunca | Núcleo estável |
| Conceitos: DPS, NFS-e, evento, chave | Quase nunca | Modelo de domínio estável |
| Laravel (versões, fachadas) | Todo ano | Camada fina, sem regra dentro |

O que muda muito fica na borda e é trocável. O que muda pouco fica no centro e não depende de nada.

## Camadas

```
┌────────────────────────────────────────────────────────────────────┐
│ Laravel        ServiceProvider · Facade Nfse · config · comandos   │
│                jobs · eventos · migrations · Nfse::fake()          │
├────────────────────────────────────────────────────────────────────┤
│ Aplicação      Casos de uso: EmitirNfse · ConsultarNfse ·          │
│                RegistrarEvento · SincronizarDfe · GerarDanfse …    │
├────────────────────────────────────────────────────────────────────┤
│ Domínio        Dps · Nfse · Evento · ChaveAcesso · IdDps ·         │
│                Dinheiro · Cnpj/Cpf · Situacao · enums              │
│                Contratos (portas): Transporte · Assinador ·        │
│                Leiaute · RepositorioDeCertificados · Sequencia ·   │
│                CursorNsu · GeradorDanfse                           │
├────────────────────────────────────────────────────────────────────┤
│ Infraestrutura Adaptadores: transporte mTLS · assinador OpenSSL ·  │
│                leiautes v1.01 / v1.02 · clientes Sefin / ADN ·     │
│                validador XSD · repositórios Eloquent · DANFSe      │
└────────────────────────────────────────────────────────────────────┘
```

Regra de dependência: cada camada só conhece as de baixo no desenho, e o **Domínio não conhece
ninguém** (nem Laravel, nem HTTP, nem XML concreto). A Infraestrutura implementa contratos do
Domínio. Isso é verificado por teste (FF-02).

## Estrutura de pastas

```
src/
  Dominio/
    Documentos/        Dps, Nfse, Evento, DocumentoDistribuido
    Identificadores/   ChaveAcesso, IdDps, IdEvento, Nsu
    Valores/           Dinheiro, Aliquota, Cnpj, Cpf, CodigoMunicipio, Competencia
    Eventos/           TipoEvento + um pedido por tipo (PedidoCancelamento, …)
    Enums/             Ambiente, TipoEmitente, MotivoCancelamento, Situacao, …
    Contratos/         portas
    Erros/             hierarquia de exceções
  Aplicacao/           um caso de uso por arquivo
  Infra/
    Transporte/        cliente mTLS, limitador, retry
    Certificado/       leitura de PFX, repositórios
    Assinatura/
    Leiaute/
      V101/  V102/     metadados gerados + ajustes de cada versão
    Sefin/  Adn/       clientes e mapeamento de respostas
    Xsd/
    Persistencia/      Eloquent
    Danfse/
    Catalogos/
  Laravel/             provider, facade, comandos, jobs, eventos, testing
  Municipio/           módulo separado (M9), mesma divisão interna
config/nfse.php
resources/
  xsd/<pacote>/        esquemas oficiais por pacote
  leiautes/            metadados gerados
  catalogos/           tabelas de domínio
tools/                 gerador de metadados a partir do XSD (só desenvolvimento)
```

Nomes de domínio ficam em português, iguais aos do leiaute oficial (ADR-0002).

## Os quatro eixos de evolução

### 1. Endpoints como dado

`config/nfse.php` traz um catálogo: sistema → geração (`v1`, `v2`) → ambiente → base URL. Trocar
URL, apontar para emissor municipal que segue o padrão nacional ou adotar um `v3` é editar
configuração. O teste FF-01 compara o catálogo com os Swaggers guardados.

### 2. Leiaute como estratégia

```php
interface Leiaute {
    public function versao(): string;                 // "1.01", "1.02"
    public function pacoteXsd(): string;              // pasta em resources/xsd
    public function serializarDps(Dps $dps): string;  // XML sem assinatura
    public function lerNfse(string $xml): Nfse;
    public function serializarPedidoEvento(PedidoEvento $p): string;
    public function lerEvento(string $xml): Evento;
    public function lerChave(string $chave): ChaveAcesso;
}
```

O `Dps` do domínio é uma árvore de dados **independente de versão**. Cada `Leiaute` sabe ordenar
e posicionar os campos usando metadados gerados do XSD (`tools/gerar-leiaute`), mais uma lista
curta de ajustes escritos à mão (campo que mudou de grupo, grupo que foi fundido). Sair uma nota
técnica nova vira: baixar XSD → rodar gerador → escrever os ajustes → rodar os testes de fixtures.

### 3. Resolução de leiaute isolada

`ResolvedorDeLeiaute::para(Ambiente, geração, data)` devolve o `Leiaute`. A tabela de vigência
fica em configuração. É o único lugar que sabe de datas de transição.

### 4. Portas para o que o usuário pode querer trocar

Onde guardar certificados, como numerar DPS, onde guardar o cursor de NSU, como gerar PDF. Todos
têm implementação padrão que funciona sem configurar, e contrato para substituir.

## Fluxo de uma emissão

1. `Nfse::emitir($dps)` → caso de uso `EmitirNfse`.
2. Resolve emitente e certificado; resolve leiaute; preenche série e número se faltarem.
3. Valida regras locais → serializa → **valida contra o XSD** → assina.
4. Persiste a tentativa com o Id da DPS (se a persistência estiver ligada).
5. GZip + Base64 → `POST /nfse`.
6. Sucesso: descompacta, lê a NFS-e, persiste, dispara `NfseEmitida`, devolve `Nfse`.
7. Rejeição: `RejeicaoFiscal` com todos os apontamentos.
8. Falha de rede: consulta `GET /dps/{id}`. Se a nota existe, recupera e segue do passo 6. Se
   não, lança `FalhaDeTransporte`, que é seguro repetir com o **mesmo** número.

## O que fica fora

- Emissão por sistemas municipais próprios fora do padrão nacional (ABRASF e variações).
- Cálculo de tributos. O pacote transporta o que o usuário informa e o que a Sefin calcula.
- Certificado A3 em token ou cartão. Só A1 (arquivo). O contrato de assinatura permite plugar HSM.
