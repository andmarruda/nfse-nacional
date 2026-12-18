# Armadilhas conhecidas

Tudo aqui é `[CAMPO]`: relato de terceiros que integraram em produção em 2026, salvo indicação.
Cada item deve virar teste ou decisão de projeto, e ser confirmado em produção restrita quando
houver certificado (T-003).

## Transporte

| # | Armadilha | O que o pacote faz |
|---|---|---|
| A-01 | A Sefin derruba conexões HTTP/2 | Forçar HTTP/1.1 no cliente |
| A-02 | `.pfx` só com o certificado folha falha no handshake com o ADN | Enviar a cadeia quando existir; mensagem de erro clara quando não |
| A-03 | Sefin e ADN usam cadeias de servidor diferentes | Não fixar CA única; usar o bundle do sistema, com opção de bundle próprio |
| A-04 | ADN responde **429** em chamadas seguidas (6 a 8 s de intervalo funcionou). O corpo vem em HTML | Limitador por host + exceção própria para 429 |
| A-05 | Swagger responde 403 sem certificado | Só documentação |

## Emissão

| # | Armadilha | O que o pacote faz |
|---|---|---|
| A-10 | Timeout na emissão **não significa que a nota não foi gerada** | Persistir o Id da DPS antes de enviar; em falha de rede, consultar `GET /dps/{id}` antes de reenviar. Nunca renumerar |
| A-11 | `dhEmi` no mesmo segundo do envio é rejeitada como futura (`E0008`) | Recuar `dhEmi` (padrão 60 s, configurável), sem cruzar a meia-noite |
| A-12 | Servidor em UTC gera competência de "amanhã" à noite (`E0015`) | Datas fiscais sempre em `America/Sao_Paulo` |
| A-13 | `tpAmb` do XML diferente do ambiente da requisição (`E0006`) | Ambiente vem de um único lugar |
| A-14 | Prestador emitente (`tpEmit=1`) não pode informar nome, endereço nem NIF (`E0121`, `E0128`, `E0112`) | Validação local |
| A-15 | Prefixo de namespace no XML é rejeitado (`E1228`) | Serializador sem prefixos |
| A-16 | XML fora do schema do endpoint (`E1235`) quase sempre é leiaute errado para o ambiente | Validar contra o XSD do leiaute escolhido antes de enviar; mensagem aponta o leiaute |
| A-17 | Série e número da DPS não podem repetir por emitente | Sequência com trava no banco (contrato substituível) |
| A-18 | Valores exigem exatamente duas casas | Tipo `Dinheiro` com arredondamento explícito; sem `float` |
| A-19 | Alíquota informada por ME/EPP do Simples sem retenção é rejeitada (`E0625`) | Regra no validador de DPS |
| A-20 | Emissão por tomador ou intermediário não era aceita (`E9996`) | Modelar os três `tpEmit`, documentar a limitação |

## Consulta e situação

| # | Armadilha | O que o pacote faz |
|---|---|---|
| A-30 | Nota cancelada continua com `cStat 100`: o XML da NFS-e nunca muda | Situação é calculada pelos eventos, nunca pelo `cStat` |
| A-31 | O ADN atrasa: segundos em produção restrita, de minutos a horas em produção | Após escrever, confiar no retorno da operação; conferência imediata é na Sefin (R-06) |
| A-32 | Enquanto a nota não chega ao ADN, ele responde 404 com `E2241` | Tratar como "ainda não disponível", não como erro |
| A-33 | Sem `cnpjConsulta`, o ADN de produção devolveu `REJEICAO` sem erro algum | Sempre enviar `cnpjConsulta` (CNPJ do certificado por padrão) |
| A-34 | `GET /dps/{id}` devolve chave nula para quem não é parte da nota | Resposta distingue "gerada" de "chave conhecida" |

## Parâmetros municipais

| # | Armadilha | O que o pacote faz |
|---|---|---|
| A-40 | `aderenteEmissorNacional = true` não garante que o município aceite emissão. São Paulo respondia situação 0 e emitia | Convênio é informativo. Nunca bloquear emissão por ele |
| A-41 | Rotas com código de serviço respondem 400 para qualquer código | Implementar, e devolver resultado "indisponível" em vez de estourar |
| A-42 | `E0084` e `E0120`: contribuinte sem cadastro no CNC do município | Mensagem orientando que é cadastro, não código |

## Eventos

| # | Armadilha | O que o pacote faz |
|---|---|---|
| A-50 | Cancelamento vai ao ambiente que gerou a nota (`E0831`). Nota de sistema municipal cancela-se lá | Checar `ambGer` da NFS-e antes de enviar, quando o XML estiver disponível |
| A-51 | Regras de prazo, valor e tributo recolhido dependem do município (`E0822`, `E0823`, `E0824`, `E0827`) | Mapear os códigos para exceções legíveis |
| A-52 | Uma manifestação por autor e por nota (`E1833`) | Idem |
| A-53 | Autor do evento é o CNPJ do certificado; outro estabelecimento só com mesma raiz (`E0812`) | Autor padrão = certificado |

## Assinatura

`[VERIFICAR]` As implementações lidas divergem entre RSA-SHA1 e RSA-SHA256. A T-012 resolve isso
lendo o manual de integração e validando em produção restrita, e registra o resultado em ADR.

## A-XSD-1: TSSerieDPS do XSD 1.01 oficial tem âncoras `^…$`

`TSSerieDPS` no pacote 1.01 usa `^0{0,4}\d{1,5}$`. Em XSD `^` e `$` são caracteres literais, então nenhuma série casa. Os pacotes `1.01-prodrest-*` e `1.02` usam `[0-9]{1,4}|[0-8][0-9]{4}`. O `ValidadorXsd` descarta só esse falso negativo (confere o valor sem as âncoras) e não altera o XSD oficial. `[CAMPO]`: o regex efetivo aceito pela Sefin em produção deve ser confirmado na T-003.
