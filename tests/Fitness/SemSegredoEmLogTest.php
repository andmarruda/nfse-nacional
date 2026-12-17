<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Fitness;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Erros\CertificadoInvalido;
use Andmarruda\NfseNacional\Dominio\Erros\NfseException;
use Andmarruda\NfseNacional\Infra\Certificado\RepositorioDeEmitentesPorConfiguracao;
use Andmarruda\NfseNacional\Tests\Apoio\CertificadoDeTeste;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * FF-09: senha, chave privada e bytes do PFX nunca aparecem em mensagem, __toString, print_r,
 * json_encode nem var_export de certificado ou de exceção.
 */
final class SemSegredoEmLogTest extends TestCase
{
    private const SENHA = 'SenhaSuperSecreta-9f3a';

    private CertificadoDeTeste $teste;

    protected function setUp(): void
    {
        $this->teste = CertificadoDeTeste::gerar(senha: self::SENHA);
    }

    /**
     * @return list<string>
     */
    private function segredos(): array
    {
        $corpoDaChave = (string) preg_replace('/-----[^-]+-----|\s/', '', $this->teste->chavePem);

        return [
            self::SENHA,
            'PRIVATE KEY',
            substr($corpoDaChave, 20, 60),
            base64_encode($this->teste->pfx),
            substr(base64_encode($this->teste->pfx), 40, 60),
            substr($this->teste->pfx, 10, 40),
        ];
    }

    private function conferir(string $texto, string $origem): void
    {
        foreach ($this->segredos() as $segredo) {
            $this->assertStringNotContainsString($segredo, $texto, "Segredo vazou em {$origem}.");
        }
    }

    private function conferirTudo(object $objeto, string $origem): void
    {
        $this->conferir(print_r($objeto, true), "{$origem}: print_r");
        $this->conferir(var_export($objeto, true), "{$origem}: var_export");
        $this->conferir((string) json_encode($objeto), "{$origem}: json_encode");
        if ($objeto instanceof Throwable) {
            $this->conferir($objeto->getMessage(), "{$origem}: getMessage");
            $this->conferir((string) $objeto, "{$origem}: __toString");
            $this->conferir($objeto->getTraceAsString(), "{$origem}: trace");
            $this->conferir(json_encode($objeto instanceof NfseException ? $objeto->contexto() : []) ?: '', "{$origem}: contexto");
        } elseif (method_exists($objeto, '__toString')) {
            $this->conferir((string) $objeto, "{$origem}: __toString");
        }
    }

    public function test_certificado_nao_expoe_segredos(): void
    {
        $certificado = Certificado::dePfx($this->teste->pfx, self::SENHA);

        $this->conferirTudo($certificado, 'Certificado');
        ob_start();
        var_dump($certificado);
        $this->conferir((string) ob_get_clean(), 'Certificado: var_dump');
    }

    public function test_senha_errada_nao_vaza(): void
    {
        try {
            Certificado::dePfx($this->teste->pfx, self::SENHA . 'x');
            $this->fail('Deveria lançar.');
        } catch (CertificadoInvalido $e) {
            $this->conferirTudo($e, 'senha errada');
        }
    }

    public function test_pfx_corrompido_nao_vaza(): void
    {
        try {
            Certificado::dePfx(substr($this->teste->pfx, 0, 200), self::SENHA);
            $this->fail('Deveria lançar.');
        } catch (CertificadoInvalido $e) {
            $this->conferirTudo($e, 'pfx corrompido');
        }
    }

    public function test_pem_com_chave_errada_nao_vaza(): void
    {
        $outro = CertificadoDeTeste::gerar();
        try {
            Certificado::dePem($this->teste->certificadoPem, $outro->chavePem);
            $this->fail('Deveria lançar.');
        } catch (CertificadoInvalido $e) {
            $this->conferirTudo($e, 'pem com chave errada');
        }
    }

    public function test_certificado_expirado_e_sem_cliente_nao_vazam(): void
    {
        $certificado = Certificado::dePfx($this->teste->pfx, self::SENHA);
        try {
            $certificado->validarParaUso((new \DateTimeImmutable())->modify('+30 years'));
            $this->fail('Deveria lançar.');
        } catch (CertificadoInvalido $e) {
            $this->conferirTudo($e, 'expirado');
        }

        $semCliente = CertificadoDeTeste::gerar(senha: self::SENHA, clientAuth: false);
        try {
            Certificado::dePfx($semCliente->pfx, self::SENHA)->validarParaUso();
            $this->fail('Deveria lançar.');
        } catch (CertificadoInvalido $e) {
            $this->conferirTudo($e, 'sem autenticação de cliente');
        }
    }

    public function test_repositorio_com_erros_de_configuracao_nao_vaza(): void
    {
        $repositorio = new RepositorioDeEmitentesPorConfiguracao([
            'padrao' => 'principal',
            'lista' => [
                'principal' => ['certificado' => 'base64:' . base64_encode($this->teste->pfx), 'senha' => self::SENHA . 'errada'],
                'sem_arquivo' => ['certificado' => '/nao/existe.pfx', 'senha' => self::SENHA],
                'sem_certificado' => ['senha' => self::SENHA],
            ],
        ]);

        foreach (['principal', 'sem_arquivo', 'sem_certificado', 'inexistente'] as $nome) {
            try {
                $repositorio->obter($nome);
                $this->fail("Deveria lançar para {$nome}.");
            } catch (NfseException $e) {
                $this->conferirTudo($e, "repositório: {$nome}");
            }
        }
    }
}
