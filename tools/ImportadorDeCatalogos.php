<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Ferramentas;

use RuntimeException;

/**
 * Converte as planilhas oficiais dos anexos em `resources/catalogos/*.php` (SPEC-14).
 * Determinístico: mesma planilha, mesmo arquivo (ordem por código, sem data de execução; o
 * cabeçalho traz o SHA-256 da planilha de origem).
 */
final class ImportadorDeCatalogos
{
    private const ANEXO_A = 'ANEXO_A-Municipios_IBGE-Paises_ISO2-v1.00.xlsx';

    private const ANEXO_B = 'ANEXO_B-NBS2-Lista_Servico_Nacional-v1.01.xlsx';

    private const ANEXO_C = 'ANEXO_C-IndOp_IBSCBS-v1.01.xlsx';

    /** @var array<string, string> */
    private const SIGLAS_DAS_UFS = [
        'Acre' => 'AC', 'Alagoas' => 'AL', 'Amapá' => 'AP', 'Amazonas' => 'AM', 'Bahia' => 'BA',
        'Ceará' => 'CE', 'Distrito Federal' => 'DF', 'Espírito Santo' => 'ES', 'Goiás' => 'GO',
        'Maranhão' => 'MA', 'Mato Grosso' => 'MT', 'Mato Grosso do Sul' => 'MS', 'Minas Gerais' => 'MG',
        'Pará' => 'PA', 'Paraíba' => 'PB', 'Paraná' => 'PR', 'Pernambuco' => 'PE', 'Piauí' => 'PI',
        'Rio de Janeiro' => 'RJ', 'Rio Grande do Norte' => 'RN', 'Rio Grande do Sul' => 'RS',
        'Rondônia' => 'RO', 'Roraima' => 'RR', 'Santa Catarina' => 'SC', 'São Paulo' => 'SP',
        'Sergipe' => 'SE', 'Tocantins' => 'TO',
    ];

    private const ANEXO_I = 'ANEXO_I-DPS_NFSe-v1.01.xlsx';

    private const ANEXO_II = 'ANEXO_II-PedRegEvt_Evt-v1.01.xlsx';

    /**
     * @param  string  $pastaDosAnexos  pasta com as planilhas (`docs/referencia/oficial/anexos`)
     * @param  string  $pastaDeSaida  `resources/catalogos`
     * @param  string  $arquivoDeArmadilhas  `docs/pesquisa/armadilhas.md` (dicas das rejeições)
     * @return list<string> arquivos escritos
     */
    public function importar(string $pastaDosAnexos, string $pastaDeSaida, string $arquivoDeArmadilhas): array
    {
        if (! is_dir($pastaDeSaida) && ! mkdir($pastaDeSaida, 0775, true)) {
            throw new RuntimeException("Não consegui criar {$pastaDeSaida}.");
        }

        $escritos = [];
        $a = $this->planilha($pastaDosAnexos, self::ANEXO_A);
        $escritos[] = $this->gravar($pastaDeSaida, 'municipios', $a['cabecalho'], $this->municipios($a['leitor']));
        $escritos[] = $this->gravar($pastaDeSaida, 'paises', $a['cabecalho'], $this->paises($a['leitor']));

        $b = $this->planilha($pastaDosAnexos, self::ANEXO_B);
        $escritos[] = $this->gravar($pastaDeSaida, 'servicos', $b['cabecalho'], $this->servicos($b['leitor']));
        $escritos[] = $this->gravar($pastaDeSaida, 'nbs', $b['cabecalho'], $this->nbs($b['leitor']));

        $c = $this->planilha($pastaDosAnexos, self::ANEXO_C);
        $escritos[] = $this->gravar($pastaDeSaida, 'indicadores_operacao', $c['cabecalho'], $this->indicadoresDeOperacao($c['leitor']));

        $i = $this->planilha($pastaDosAnexos, self::ANEXO_I);
        $ii = $this->planilha($pastaDosAnexos, self::ANEXO_II);
        $cabecalho = $i['cabecalho'];
        $cabecalho['fonte'] .= ' + ' . $ii['cabecalho']['fonte'];
        $cabecalho['versao'] .= ' + ' . $ii['cabecalho']['versao'];
        $cabecalho['sha256'] .= ' + ' . $ii['cabecalho']['sha256'];
        $escritos[] = $this->gravar($pastaDeSaida, 'rejeicoes', $cabecalho, $this->rejeicoes($i['leitor'], $ii['leitor'], $arquivoDeArmadilhas));

        return $escritos;
    }

    /**
     * @param  array<string, string>  $cabecalho
     * @param  array<array-key, array<string, string>>  $itens
     */
    private function gravar(string $pasta, string $nome, array $cabecalho, array $itens): string
    {
        ksort($itens, SORT_STRING);
        $arquivo = "{$pasta}/{$nome}.php";
        file_put_contents($arquivo, $this->codigoPhp($nome, $cabecalho, $itens));

        return $arquivo;
    }

    /**
     * @return array{leitor: LeitorDeXlsx, cabecalho: array{fonte: string, versao: string, sha256: string}}
     */
    private function planilha(string $pasta, string $nome): array
    {
        $caminho = "{$pasta}/{$nome}";
        if (! is_file($caminho)) {
            throw new RuntimeException("Planilha ausente: {$caminho}.");
        }

        $versao = preg_match('/-v(\d+\.\d+)\.xlsx$/', $nome, $m) === 1 ? $m[1] : 'sem versão no nome do arquivo';

        return [
            'leitor' => new LeitorDeXlsx($caminho),
            'cabecalho' => [
                'fonte' => $nome,
                'versao' => $versao,
                'sha256' => (string) hash_file('sha256', $caminho),
            ],
        ];
    }

    /**
     * @return array<array-key, array<string, string>>
     */
    private function municipios(LeitorDeXlsx $leitor): array
    {
        $linhas = array_slice($leitor->linhas('TAB.MUN_IBGE'), 1);

        // A coluna de sigla vem preenchida só em algumas linhas; o nome da UF vem em todas.
        // A sigla sai da tabela abaixo e as siglas que a planilha traz servem de conferência.
        foreach ($linhas as $linha) {
            $sigla = $this->texto($linha[1] ?? null);
            $nomeDaUf = $this->texto($linha[0] ?? null);
            if ($sigla !== '' && (self::SIGLAS_DAS_UFS[$nomeDaUf] ?? null) !== $sigla) {
                throw new RuntimeException("A planilha diz {$nomeDaUf} = {$sigla}, que difere da tabela do importador.");
            }
        }

        $itens = [];
        foreach ($linhas as $linha) {
            $codigo = $this->texto($linha[3] ?? null);
            if ($codigo === '' || ! ctype_digit($codigo)) {
                continue;
            }
            $nomeDaUf = $this->texto($linha[0] ?? null);
            $itens[str_pad($codigo, 7, '0', STR_PAD_LEFT)] = [
                'descricao' => $this->texto($linha[2] ?? null),
                'uf' => self::SIGLAS_DAS_UFS[$nomeDaUf] ?? throw new RuntimeException("Sem sigla para a UF '{$nomeDaUf}' no Anexo A."),
            ];
        }

        return $itens;
    }

    /**
     * @return array<array-key, array<string, string>>
     */
    private function paises(LeitorDeXlsx $leitor): array
    {
        $itens = [];
        foreach (array_slice($leitor->linhas('TAB.PAÍS_ISO2'), 1) as $linha) {
            $codigo = strtoupper($this->texto($linha[0] ?? null));
            if (preg_match('/^[A-Z]{2}$/', $codigo) === 1) {
                $itens[$codigo] = ['descricao' => $this->texto($linha[1] ?? null)];
            }
        }

        return $itens;
    }

    /**
     * Só as linhas folha (as que têm código de tributação nacional). O Excel guarda o código como
     * número e perde o zero à esquerda: `10101` vira `010101`.
     *
     * @return array<array-key, array<string, string>>
     */
    private function servicos(LeitorDeXlsx $leitor): array
    {
        $itens = [];
        foreach (array_slice($leitor->linhas('LISTA.SERV.NAC.'), 1) as $linha) {
            $codigo = $this->texto($linha[0] ?? null);
            if ($codigo === '' || ! ctype_digit($codigo)) {
                continue;
            }
            $codigo = str_pad($codigo, 6, '0', STR_PAD_LEFT);
            $itens[$codigo] = [
                'descricao' => $this->texto($linha[4] ?? null),
                'item' => substr($codigo, 0, 2),
                'subitem' => substr($codigo, 2, 2),
                'desdobro' => substr($codigo, 4, 2),
            ];
        }

        return $itens;
    }

    /**
     * Só códigos de 9 dígitos (`1.0101.11.00`); linhas de agrupamento têm menos.
     *
     * @return array<array-key, array<string, string>>
     */
    private function nbs(LeitorDeXlsx $leitor): array
    {
        $itens = [];
        foreach (array_slice($leitor->linhas('LISTA.NBS_v2.0'), 1) as $linha) {
            $codigo = str_replace('.', '', $this->texto($linha[0] ?? null));
            if (strlen($codigo) === 9 && ctype_digit($codigo)) {
                $itens[$codigo] = ['descricao' => $this->texto($linha[1] ?? null)];
            }
        }

        return $itens;
    }

    /**
     * @return array<array-key, array<string, string>>
     */
    private function indicadoresDeOperacao(LeitorDeXlsx $leitor): array
    {
        $itens = [];
        $tipo = '';
        $caracteristica = '';
        foreach (array_slice($leitor->linhas('IndOp'), 1) as $linha) {
            $tipo = $this->texto($linha[1] ?? null) ?: $tipo;
            $caracteristica = $this->texto($linha[3] ?? null) ?: $caracteristica;

            $codigo = $this->texto($linha[6] ?? null);
            if (preg_match('/^\d{6}$/', $codigo) !== 1) {
                continue;
            }

            $itens[$codigo] = [
                'descricao' => $caracteristica,
                'tipo' => $tipo,
                'local' => $this->texto($linha[7] ?? null),
            ];
        }

        return $itens;
    }

    /**
     * @return array<array-key, array<string, string>>
     */
    private function rejeicoes(LeitorDeXlsx $anexoI, LeitorDeXlsx $anexoII, string $arquivoDeArmadilhas): array
    {
        // Colunas (A = 0) de regra, aplicação, efeito, código e mensagem em cada aba de RN.
        $abas = [
            [$anexoI, 'RN_RECEPCAO_DPS', 1, 3, 4, 5, 6, 'Anexo I / RN_RECEPCAO_DPS'],
            [$anexoI, 'RN DPS_NFS-e', 3, 5, 6, 7, 8, 'Anexo I / RN DPS_NFS-e'],
            [$anexoII, 'RN EVENTOSxEVENTOS', null, null, null, null, null, ''],
            [$anexoII, 'RN EVENTO_PED.REG.EVENTO', 3, 5, 6, 7, 8, 'Anexo II / RN EVENTO_PED.REG.EVENTO'],
        ];

        $itens = [];
        foreach ($abas as [$leitor, $aba, $regra, $aplicacao, $efeito, $codigo, $mensagem, $origem]) {
            if ($regra === null) {
                continue; // matriz de eventos: não traz código de erro por linha
            }

            foreach ($leitor->linhas($aba) as $linha) {
                $cod = $this->texto($linha[$codigo] ?? null);
                if (preg_match('/^E\d{4}$/', $cod) !== 1 || isset($itens[$cod])) {
                    continue;
                }
                $itens[$cod] = [
                    'descricao' => $this->texto($linha[$mensagem] ?? null),
                    'regra' => $this->texto($linha[$regra] ?? null),
                    'aplicacao' => $this->texto($linha[$aplicacao] ?? null),
                    'efeito' => $this->texto($linha[$efeito] ?? null),
                    'origem' => $origem,
                ];
            }
        }

        foreach ($this->dicasDasArmadilhas($arquivoDeArmadilhas) as $cod => [$armadilha, $dica]) {
            if (isset($itens[$cod])) {
                $itens[$cod]['armadilha'] = $armadilha;
                $itens[$cod]['dica'] = $dica;
            }
        }

        return $itens;
    }

    /**
     * @return array<string, array{string, string}> código → [id da armadilha, tratamento]
     */
    private function dicasDasArmadilhas(string $arquivo): array
    {
        $dicas = [];
        foreach (file($arquivo, FILE_IGNORE_NEW_LINES) ?: [] as $linha) {
            if (preg_match('/^\|\s*(A-\d+)\s*\|(.*)\|(.*)\|\s*$/', $linha, $m) !== 1) {
                continue;
            }
            if (preg_match_all('/E\d{4}/', $m[2], $codigos) === 0) {
                continue;
            }
            foreach (array_unique($codigos[0]) as $cod) {
                $dicas[$cod] ??= [$m[1], trim($m[3])];
            }
        }

        return $dicas;
    }

    private function texto(?string $valor): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $valor) ?? '');
    }

    /**
     * @param  array<string, string>  $cabecalho
     * @param  array<array-key, array<string, string>>  $itens
     */
    private function codigoPhp(string $nome, array $cabecalho, array $itens): string
    {
        $aspas = static fn(string $s): string => "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $s) . "'";

        $saida = "<?php\n\ndeclare(strict_types=1);\n\n";
        $saida .= "// GERADO por tools/importar-catalogos a partir de planilha oficial. NÃO EDITE à mão.\n";
        $saida .= "// Catálogo: {$nome}\n";
        $saida .= "// Fonte:   {$cabecalho['fonte']}\n";
        $saida .= "// Versão:  {$cabecalho['versao']}\n";
        $saida .= "// SHA-256: {$cabecalho['sha256']}\n\n";
        $saida .= "return [\n    'cabecalho' => [\n";
        foreach ($cabecalho as $chave => $valor) {
            $saida .= "        {$aspas($chave)} => {$aspas($valor)},\n";
        }
        $saida .= "    ],\n    'itens' => [\n";
        foreach ($itens as $codigo => $dados) {
            $campos = [];
            foreach ($dados as $chave => $valor) {
                $campos[] = "{$aspas((string) $chave)} => {$aspas($valor)}";
            }
            $saida .= "        {$aspas((string) $codigo)} => [" . implode(', ', $campos) . "],\n";
        }

        return $saida . "    ],\n];\n";
    }
}
