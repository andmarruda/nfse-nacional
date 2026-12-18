# ADR-0013: Forma canônica da árvore é a do leiaute 1.02; 1.01 ganha ajustes

**Situação:** aceita · **Data:** 18/12/2026 · **Complementa:** ADR-0003

## Contexto

O ADR-0003 previa a forma canônica da árvore da DPS na versão mais antiga (1.01) e ajustes para
as novas. Quando a T-025 começou, o XSD 1.02 (NT 009) já estava no repositório e difere do 1.01
de modo material no IBS/CBS (`finNFSe`, `indDest` e `dest` sobem para `infDPS`; `CST` e
`cClassTrib` ficam antes de `gIBSCBS`; `vAjusteBC` funde `vDedRed` e `gReeRepRes`; `imovel`
reestruturado; chave de acesso nova). Construir a API fluente sobre o 1.01 obrigaria a
reescrevê-la na T-028.

## Decisão

- A forma canônica (o que `Dps` guarda e o que o usuário monta) é a do **1.02**.
- `LeiauteV102` serializa a árvore como está. `LeiauteV101` aplica ajustes 1.02 → 1.01 em
  `serializar()` e os desfaz em `ler()`.
- Só viram ajuste os **reposicionamentos que a NT 009 declara** (itens 2.11 e 2.16):
  `finNFSe`, `indDest`, `dest`, `CST`, `cClassTrib` (`ReposicionarIbsCbsDaDps`).
- Sem o grupo `IBSCBS`, `finNFSe` e `indDest` valem `0` nos dois leiautes (único valor aceito pelos
  XSD) e são omitidos no 1.01. Qualquer outro valor, ou `dest`, falha.
- Grupos reestruturados sem correspondência 1:1 oficial (`vAjusteBC` × `vDedRed`, `imovel`,
  `bensMoveis`, `condominios`, campos novos de `comExt` e `atvEvento`; na NFS-e `emitRepres`,
  `verCalcIBSCBS`, `vCalcAjusteBC*`) **não são convertidos**: falham com
  `CampoNaoSuportadoNoLeiaute`. Converter por palpite produziria nota com valor fiscal errado.
- O desfecho de cada uma das 14 fixtures de DPS no 1.01 é declarado no teste FF-03.

## Consequências

- Quem usa o pacote escreve uma vez; a mesma `Dps` simples gera XML válido nos dois leiautes.
- Uma DPS com recurso só do 1.02 recusada no 1.01 diz qual campo não tem lugar.
- Se o Anexo VIII (tabela de correlação 1.01 × 1.02), hoje fora do repositório, trouxer
  correspondências oficiais, cada uma entra como novo ajuste, sem mudar a API.
