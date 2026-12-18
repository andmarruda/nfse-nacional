<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Valores;

use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;

/**
 * Endereço de uma parte da DPS (`TCEndereco`): nacional (município + CEP) ou no exterior.
 */
final readonly class Endereco
{
    private function __construct(
        private string $logradouro,
        private string $numero,
        private string $bairro,
        private ?string $complemento,
        private ?CodigoMunicipio $municipio,
        private ?string $cep,
        private ?string $pais,
        private ?string $codigoPostal,
        private ?string $cidade,
        private ?string $estado,
    ) {}

    public static function nacional(string $logradouro, string $numero, string $bairro, string|int|CodigoMunicipio $municipio, string $cep, ?string $complemento = null): self
    {
        $cepLimpo = (string) preg_replace('/\D/', '', $cep);
        if (strlen($cepLimpo) !== 8) {
            throw new ErroDeValidacao("CEP inválido: '{$cep}'. São 8 dígitos.");
        }

        return new self(
            $logradouro,
            $numero,
            $bairro,
            $complemento,
            $municipio instanceof CodigoMunicipio ? $municipio : CodigoMunicipio::de($municipio),
            $cepLimpo,
            null,
            null,
            null,
            null,
        );
    }

    public static function exterior(string $logradouro, string $numero, string $bairro, string $pais, string $codigoPostal, string $cidade, string $estado, ?string $complemento = null): self
    {
        $pais = strtoupper($pais);
        if (preg_match('/^[A-Z]{2}$/D', $pais) !== 1) {
            throw new ErroDeValidacao("País inválido: '{$pais}'. Use o código ISO de 2 letras.");
        }

        return new self($logradouro, $numero, $bairro, $complemento, null, null, $pais, $codigoPostal, $cidade, $estado);
    }

    public function ehNacional(): bool
    {
        return $this->municipio !== null;
    }

    /**
     * Pares caminho => valor, a partir de `$prefixo` (o grupo que contém `end`, ex.: `toma`).
     *
     * @return array<string, string>
     */
    public function campos(string $prefixo): array
    {
        $base = $prefixo . '.end.';
        $campos = [];

        if ($this->municipio !== null && $this->cep !== null) {
            $campos[$base . 'endNac.cMun'] = $this->municipio->codigo();
            $campos[$base . 'endNac.CEP'] = $this->cep;
        } else {
            $campos[$base . 'endExt.cPais'] = (string) $this->pais;
            $campos[$base . 'endExt.cEndPost'] = (string) $this->codigoPostal;
            $campos[$base . 'endExt.xCidade'] = (string) $this->cidade;
            $campos[$base . 'endExt.xEstProvReg'] = (string) $this->estado;
        }

        $campos[$base . 'xLgr'] = $this->logradouro;
        $campos[$base . 'nro'] = $this->numero;
        if ($this->complemento !== null && $this->complemento !== '') {
            $campos[$base . 'xCpl'] = $this->complemento;
        }
        $campos[$base . 'xBairro'] = $this->bairro;

        return $campos;
    }
}
