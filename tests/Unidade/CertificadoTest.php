<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Erros\CertificadoInvalido;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Tests\Apoio\CertificadoDeTeste;
use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;

final class CertificadoTest extends TestCase
{
    public function test_le_pfx_e_extrai_cnpj_do_oid(): void
    {
        $teste = CertificadoDeTeste::gerar('11222333000181');
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);

        $this->assertSame('11222333000181', (string) $certificado->titular());
        $this->assertTrue($certificado->titular()?->ehCnpj());
        $this->assertSame('EMPRESA TESTE LTDA:11222333000181', $certificado->nome());
        $this->assertTrue($certificado->permiteAutenticacaoDeCliente());
        $this->assertFalse($certificado->expirado());
    }

    public function test_extrai_cnpj_alfanumerico(): void
    {
        $teste = CertificadoDeTeste::gerar('12ABC34501DE35');
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);

        $this->assertSame('12ABC34501DE35', (string) $certificado->titular());
    }

    public function test_extrai_cpf_do_oid_de_pessoa_fisica(): void
    {
        $teste = CertificadoDeTeste::gerar('52998224725', nome: 'FULANO DE TAL');
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);

        $this->assertTrue($certificado->titular()?->ehCpf());
        $this->assertSame('52998224725', (string) $certificado->titular());
    }

    public function test_usa_o_cn_quando_nao_ha_oid(): void
    {
        $teste = CertificadoDeTeste::gerar('11222333000181', comOid: false);
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);

        $this->assertSame('11222333000181', (string) $certificado->titular());
    }

    public function test_le_pem(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $certificado = Certificado::dePem($teste->certificadoPem, $teste->chavePem);

        $this->assertSame('11222333000181', (string) $certificado->titular());
        $this->assertStringContainsString('PRIVATE KEY', $certificado->chavePrivadaPem());
    }

    public function test_senha_errada(): void
    {
        $teste = CertificadoDeTeste::gerar();

        $this->expectException(CertificadoInvalido::class);
        $this->expectExceptionMessage('senha incorreta');
        Certificado::dePfx($teste->pfx, 'errada');
    }

    public function test_arquivo_que_nao_e_pfx(): void
    {
        $this->expectException(CertificadoInvalido::class);
        Certificado::dePfx('isto não é um pfx', 'x');
    }

    public function test_pem_com_chave_de_outro_certificado(): void
    {
        $a = CertificadoDeTeste::gerar();
        $b = CertificadoDeTeste::gerar();

        $this->expectException(CertificadoInvalido::class);
        $this->expectExceptionMessage('não corresponde');
        Certificado::dePem($a->certificadoPem, $b->chavePem);
    }

    public function test_pem_com_chave_invalida(): void
    {
        $teste = CertificadoDeTeste::gerar();

        $this->expectException(CertificadoInvalido::class);
        Certificado::dePem($teste->certificadoPem, 'lixo');
    }

    public function test_pem_com_certificado_invalido(): void
    {
        $teste = CertificadoDeTeste::gerar();

        $this->expectException(CertificadoInvalido::class);
        Certificado::dePem('lixo', $teste->chavePem);
    }

    public function test_expiracao(): void
    {
        $teste = CertificadoDeTeste::gerar(dias: 30);
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);
        $daqui400 = (new DateTimeImmutable())->modify('+400 days');

        $this->assertFalse($certificado->expirado());
        $this->assertTrue($certificado->expirado($daqui400));
        $this->assertContains($certificado->venceEmDias(), [29, 30]);
        $this->assertLessThan(0, $certificado->venceEmDias($daqui400));

        $this->expectException(CertificadoInvalido::class);
        $this->expectExceptionMessage('expirou');
        $certificado->validarParaUso($daqui400);
    }

    public function test_certificado_ainda_nao_valido(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);

        $this->expectException(CertificadoInvalido::class);
        $this->expectExceptionMessage('ainda não é válido');
        $certificado->validarParaUso((new DateTimeImmutable())->modify('-10 years'));
    }

    public function test_sem_autenticacao_de_cliente(): void
    {
        $teste = CertificadoDeTeste::gerar(clientAuth: false);
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);

        $this->assertFalse($certificado->permiteAutenticacaoDeCliente());
        $this->expectException(CertificadoInvalido::class);
        $this->expectExceptionMessage('Autenticação do Cliente');
        $certificado->validarParaUso();
    }

    public function test_certificado_valido_passa_na_validacao_de_uso(): void
    {
        $teste = CertificadoDeTeste::gerar();

        Certificado::dePfx($teste->pfx, $teste->senha)->validarParaUso();
        $this->addToAssertionCount(1);
    }

    public function test_nao_e_serializavel(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);

        $this->expectException(LogicException::class);
        serialize($certificado);
    }

    public function test_exigir_titular_lanca_erro_de_validacao(): void
    {
        $this->expectException(ErroDeValidacao::class);
        $this->semTitular()->exigirTitular();
    }

    private function semTitular(): Certificado
    {
        // Certificado cujo CN não traz documento e sem OID: não tem como saber o titular.
        $cnf = (string) tempnam(sys_get_temp_dir(), 'cnf');
        file_put_contents($cnf, "[req]\ndistinguished_name = dn\nprompt = no\n[dn]\nCN = x\n");
        $chave = openssl_pkey_new(['private_key_bits' => 2048, 'config' => $cnf]);
        $this->assertInstanceOf(\OpenSSLAsymmetricKey::class, $chave);
        $paraCsr = $chave;
        $csr = openssl_csr_new(['commonName' => 'SEM DOCUMENTO'], $paraCsr, ['config' => $cnf]);
        $this->assertInstanceOf(\OpenSSLCertificateSigningRequest::class, $csr);
        $x509 = openssl_csr_sign($csr, null, $chave, 30, ['config' => $cnf]);
        $this->assertInstanceOf(\OpenSSLCertificate::class, $x509);
        $cert = '';
        $pem = '';
        openssl_x509_export($x509, $cert);
        openssl_pkey_export($chave, $pem, null, ['config' => $cnf]);
        @unlink($cnf);
        $this->assertIsString($cert);
        $this->assertIsString($pem);

        return Certificado::dePem($cert, $pem);
    }
}
