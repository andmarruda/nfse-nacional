# M8: Fechamento da versão 1.0

## T-080: Emissão por decisão judicial

**Ler:** SPEC-06 (`EmitirPorDecisaoJudicial`), "Manual Contribuintes, decisão
administrativa/judicial" (T-002), R-09.

**Entregas**

- `NfseDecisaoJudicial::sobre(Dps)` com os campos que a Sefin normalmente calcula.
- Cálculo do DV e montagem da chave conforme o leiaute (resolver o `[VERIFICAR]` da SPEC-05).
- `Leiaute::serializarNfse()`; assinatura de `infNFSe`.
- `Aplicacao\EmitirPorDecisaoJudicial`; `Nfse::emitirPorDecisaoJudicial()`.
- Documentação marcando como experimental.

**Aceite:** XML valida em `NFSe_v*.xsd`; chave gerada passa no próprio leitor de chave; teste
de DV com exemplos de chaves reais (extraídas de fixtures ou do manual).

---

## T-081: Release 4 da NT 009 e revisão de vigências

**Ler:** página "Atualizações e Implantações" de gov.br (pedir ao Anderson se não houver acesso).

**Entregas**

- Se o release 4 tiver XSD: novo pacote, metadados, ajustes, fixtures (mesmo roteiro da T-028).
- Datas de desligamento dos endpoints v1, se divulgadas, em `config/nfse.php` e no README.
- Padrão de `nfse.geracao` revisado: passa a `v2` quando o 1.02 estiver validado em produção
  restrita.
- `docs/uso/atualizando-leiaute.md`: o passo a passo de adoção de nota técnica nova, escrito a
  partir do que foi feito nas T-028 e T-081.

**Aceite:** todas as fitness functions verdes; roteiro de atualização testado por alguém que não
o escreveu (ou pelo executor seguindo-o literalmente numa branch limpa).

---

## T-082: Documentação de uso

**Entregas**

- `README.md` final: o que é, instalação, emissão em 8 linhas, tabela de recursos cobertos
  (gerada do `CatalogoDeOperacoes`), requisitos, situação dos leiautes, link para o guia.
- `docs/uso/`: configuração; emitir (com os perfis das fixtures como receitas); consultar;
  cancelar, substituir, manifestar; distribuição; parâmetros municipais; DANFSe; vários
  emitentes; testes com `fake()`; erros e o que fazer com cada um; produção (checklist);
  atualizando leiaute.
- `docs/uso/conceitos.md`: DPS × NFS-e, síncrono, identificadores, ambientes, atraso do ADN,
  por que a situação não vem do `cStat`.
- Todo bloco de código da documentação é executado por teste (extrair e rodar, ou manter cópia
  em `tests/Documentacao/`).

**Aceite:** um desenvolvedor Laravel sem experiência fiscal consegue emitir em produção
restrita seguindo só o README e `docs/uso/configuracao.md` (o Anderson valida).

---

## T-083: Versão 1.0

**Entregas**

- Revisão final das fitness functions e da matriz de CI.
- Auditoria de segurança: FF-09, permissões de arquivos temporários, verificação TLS sem
  desligamento, leitura de XML, dependências (`composer audit`).
- `CHANGELOG.md`, `UPGRADE.md` (vazio, com a política de versão: SemVer; mudança de leiaute
  obrigatória por norma entra como versão menor com nota destacada).
- `SECURITY.md`.
- Tag `v1.0.0` e publicação no Packagist (**ação do Anderson**).
- Lista do que ficou `[VERIFICAR]` ou experimental, visível no README.

**Aceite:** instalação limpa a partir do Packagist num Laravel novo, seguindo o README, emite
com `fake()` e, com certificado, em produção restrita.
