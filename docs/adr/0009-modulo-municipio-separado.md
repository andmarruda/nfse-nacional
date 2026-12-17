# ADR-0009: APIs de município em módulo separado

**Situação:** aceita · **Data:** 17/12/2026

## Contexto

"100% dos recursos" inclui APIs que só um município conveniado usa: compartilhar lotes com o ADN,
alimentar o CNC, manter parâmetros, registrar eventos de ofício. Exigem e-CNPJ do município e
autorização do Comitê Gestor. Quase nenhum usuário do pacote terá esse acesso, e não há como
testá-las sem ele.

## Decisão

- O papel de contribuinte é o núcleo e define a versão 1.0.
- As APIs de município ficam em `src/Municipio/`, com fachada própria (`NfseMunicipio`),
  registradas só quando `nfse.municipio.habilitado = true`.
- Compartilham domínio, transporte, assinatura e leiaute com o núcleo.
- Entram no marco M9, depois do 1.0, marcadas como experimentais até alguém validar com acesso
  real.

## Consequências

- A FF-01 cobra os endpoints de município desde o começo, pela lista de "planejado em M9", então
  a cobertura total continua rastreada.
- Quem é contribuinte não carrega superfície que não usa.
