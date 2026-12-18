<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Unidade;

use Andmarruda\NfseNacional\Dominio\Assinatura\AlgoritmosDeAssinatura;
use Andmarruda\NfseNacional\Dominio\Certificado\Certificado;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeConfiguracao;
use Andmarruda\NfseNacional\Dominio\Erros\ErroDeValidacao;
use Andmarruda\NfseNacional\Infra\Assinatura\AssinadorXmlDsig;
use Andmarruda\NfseNacional\Tests\Apoio\CertificadoDeTeste;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AssinadorTest extends TestCase
{
    private const ID = 'DPS351110211222333000181000900000000000001';

    private const DPS = '<DPS versao="1.01" xmlns="http://www.sped.fazenda.gov.br/nfse"><infDPS Id="DPS351110211222333000181000900000000000001"><tpAmb>2</tpAmb><xDesc>Serviço de teste ção &amp; açúcar</xDesc></infDPS></DPS>';

    private Certificado $certificado;

    protected function setUp(): void
    {
        $teste = CertificadoDeTeste::gerar();
        $this->certificado = Certificado::dePfx($teste->pfx, $teste->senha);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function perfis(): array
    {
        return ['sha1' => ['sha1'], 'sha256' => ['sha256'], 'sha256-exc' => ['sha256-exc']];
    }

    #[DataProvider('perfis')]
    public function test_assina_e_verifica(string $perfil): void
    {
        $assinador = new AssinadorXmlDsig(AlgoritmosDeAssinatura::perfil($perfil));
        $assinado = $assinador->assinar(self::DPS, self::ID, $this->certificado);

        $resultado = $assinador->verificar($assinado);

        $this->assertTrue($resultado->valida, (string) $resultado->motivo);
        $this->assertSame([self::ID], $resultado->idsAssinados);
        $this->assertNotNull($resultado->certificadoPem);
    }

    public function test_verifica_com_um_assinador_de_outro_perfil(): void
    {
        $assinado = (new AssinadorXmlDsig(AlgoritmosDeAssinatura::perfil('sha256-exc')))->assinar(self::DPS, self::ID, $this->certificado);

        $this->assertTrue((new AssinadorXmlDsig())->verificar($assinado)->valida);
    }

    public function test_assinatura_fica_ao_lado_do_elemento_e_sem_prefixo(): void
    {
        $assinado = (new AssinadorXmlDsig())->assinar(self::DPS, self::ID, $this->certificado);

        $this->assertStringContainsString('</infDPS><Signature xmlns="http://www.w3.org/2000/09/xmldsig#"><SignedInfo>', $assinado);
        $this->assertStringContainsString('<Reference URI="#' . self::ID . '">', $assinado);
        $this->assertDoesNotMatchRegularExpression('/<\/?[A-Za-z]+:[A-Za-z]/', $assinado);
        $this->assertStringContainsString('rsa-sha1', $assinado);
        $this->assertStringContainsString('<X509Certificate>', $assinado);
    }

    public function test_alterar_um_caractere_do_conteudo_assinado_falha(): void
    {
        $assinador = new AssinadorXmlDsig();
        $assinado = $assinador->assinar(self::DPS, self::ID, $this->certificado);
        $adulterado = str_replace('<tpAmb>2</tpAmb>', '<tpAmb>1</tpAmb>', $assinado);

        $resultado = $assinador->verificar($adulterado);

        $this->assertFalse($resultado->valida);
        $this->assertStringContainsString('digest', (string) $resultado->motivo);
    }

    public function test_alterar_o_signed_info_falha(): void
    {
        $assinador = new AssinadorXmlDsig();
        $assinado = $assinador->assinar(self::DPS, self::ID, $this->certificado);
        $adulterado = (string) preg_replace('/<DigestValue>(.)/', '<DigestValue>A', $assinado, 1);

        $this->assertFalse($assinador->verificar($adulterado)->valida);
    }

    public function test_assinatura_de_outro_certificado_no_key_info_falha(): void
    {
        $assinador = new AssinadorXmlDsig();
        $assinado = $assinador->assinar(self::DPS, self::ID, $this->certificado);
        $outro = CertificadoDeTeste::gerar();
        $base64 = (string) preg_replace('/-----[A-Z ]+-----|\s+/', '', $outro->certificadoPem);
        $trocado = (string) preg_replace('/<X509Certificate>[^<]+</', '<X509Certificate>' . $base64 . '<', $assinado);

        $resultado = $assinador->verificar($trocado);

        $this->assertFalse($resultado->valida);
        $this->assertStringContainsString('não confere', (string) $resultado->motivo);
    }

    public function test_assinatura_preserva_acentos(): void
    {
        $assinado = (new AssinadorXmlDsig())->assinar(self::DPS, self::ID, $this->certificado);

        $this->assertStringContainsString('Serviço de teste ção &amp; açúcar', $assinado);
    }

    public function test_xml_sem_assinatura(): void
    {
        $resultado = (new AssinadorXmlDsig())->verificar(self::DPS);

        $this->assertFalse($resultado->valida);
        $this->assertStringContainsString('não contém assinatura', (string) $resultado->motivo);
    }

    public function test_verificar_rejeita_doctype(): void
    {
        $resultado = (new AssinadorXmlDsig())->verificar('<!DOCTYPE a [<!ENTITY x "y">]>' . self::DPS);

        $this->assertFalse($resultado->valida);
        $this->assertStringContainsString('DOCTYPE', (string) $resultado->motivo);
    }

    public function test_assinar_rejeita_doctype(): void
    {
        $this->expectException(ErroDeValidacao::class);
        (new AssinadorXmlDsig())->assinar('<!DOCTYPE a [<!ENTITY x "y">]>' . self::DPS, self::ID, $this->certificado);
    }

    public function test_assinar_rejeita_prefixo_de_namespace(): void
    {
        $xml = '<n:DPS xmlns:n="http://www.sped.fazenda.gov.br/nfse"><n:infDPS Id="DPS1"/></n:DPS>';

        $this->expectException(ErroDeValidacao::class);
        $this->expectExceptionMessage('prefixo');
        (new AssinadorXmlDsig())->assinar($xml, 'DPS1', $this->certificado);
    }

    public function test_id_inexistente_duplicado_ou_invalido(): void
    {
        $assinador = new AssinadorXmlDsig();

        foreach (['DPS999', "x'] | //*[@Id='", ''] as $id) {
            try {
                $assinador->assinar(self::DPS, $id, $this->certificado);
                $this->fail("Deveria rejeitar o Id {$id}.");
            } catch (ErroDeValidacao) {
                $this->addToAssertionCount(1);
            }
        }

        $duplicado = '<DPS><infDPS Id="A"/><infDPS Id="A"/></DPS>';
        $this->expectException(ErroDeValidacao::class);
        $assinador->assinar($duplicado, 'A', $this->certificado);
    }

    public function test_nao_assina_a_raiz(): void
    {
        $this->expectException(ErroDeValidacao::class);
        (new AssinadorXmlDsig())->assinar('<DPS Id="R"/>', 'R', $this->certificado);
    }

    public function test_nao_assina_duas_vezes(): void
    {
        $assinador = new AssinadorXmlDsig();
        $assinado = $assinador->assinar(self::DPS, self::ID, $this->certificado);

        $this->expectException(ErroDeValidacao::class);
        $assinador->assinar($assinado, self::ID, $this->certificado);
    }

    public function test_certificado_expirado_nao_assina(): void
    {
        $teste = CertificadoDeTeste::gerar(dias: -1);
        $certificado = Certificado::dePfx($teste->pfx, $teste->senha);

        $this->expectException(\Andmarruda\NfseNacional\Dominio\Erros\CertificadoInvalido::class);
        (new AssinadorXmlDsig())->assinar(self::DPS, self::ID, $certificado);
    }

    public function test_verificar_rejeita_algoritmo_fora_da_lista(): void
    {
        $assinador = new AssinadorXmlDsig();
        $assinado = $assinador->assinar(self::DPS, self::ID, $this->certificado);
        $trocado = str_replace('xmldsig#rsa-sha1', 'xmldsig-more#rsa-md5', $assinado);

        $resultado = $assinador->verificar($trocado);

        $this->assertFalse($resultado->valida);
        $this->assertStringContainsString('não aceito', (string) $resultado->motivo);
    }

    public function test_verificar_rejeita_referencia_externa(): void
    {
        $assinador = new AssinadorXmlDsig();
        $assinado = $assinador->assinar(self::DPS, self::ID, $this->certificado);
        $trocado = str_replace('URI="#' . self::ID . '"', 'URI="http://exemplo.invalid/x"', $assinado);

        $this->assertFalse($assinador->verificar($trocado)->valida);
    }

    public function test_perfil_desconhecido(): void
    {
        $this->expectException(ErroDeConfiguracao::class);
        AlgoritmosDeAssinatura::perfil('md5');
    }

    public function test_algoritmo_desconhecido(): void
    {
        $this->expectException(ErroDeConfiguracao::class);
        new AlgoritmosDeAssinatura('http://x/md5');
    }

    public function test_verifica_nfse_assinada_pela_sefin_quando_a_amostra_existe(): void
    {
        // Amostra real não é versionada (dados pessoais). Se existir localmente, serve de prova cruzada.
        $caminho = getenv('NFSE_AMOSTRA_ASSINADA_SEFIN');
        if ($caminho === false || ! is_file($caminho)) {
            $this->markTestSkipped('Defina NFSE_AMOSTRA_ASSINADA_SEFIN para conferir contra uma NFS-e real.');
        }

        $resultado = (new AssinadorXmlDsig())->verificar((string) file_get_contents($caminho));
        $this->assertTrue($resultado->valida, (string) $resultado->motivo);
    }
}
