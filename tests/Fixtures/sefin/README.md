# Fixtures da Sefin

JSON no formato dos schemas de `docs/referencia/openapi/sefin-nacional.json`
(`NFSePostResponseSucesso`, `NFSePostResponseErro`, `NFSeGetResponseSucesso`, `DpsGetResponse`,
`ResponseErro`). **São sintéticos**: os códigos de erro e as mensagens foram inventados para
exercitar o mapeamento de status, não vieram da Sefin. `{{NFSE_GZIP_B64}}` é trocado, no teste,
pela NFS-e sintética de `tests/Fixtures/xml/1.02` compactada (GZip + Base64).
