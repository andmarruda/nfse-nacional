<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Tests\Fitness;

use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionType;
use ReflectionUnionType;

/**
 * FF-08: nenhuma assinatura pública de `src/` aceita ou devolve `float`.
 */
final class SemFloatEmDinheiroTest extends TestCase
{
    /**
     * @return list<class-string>
     */
    private static function classes(): array
    {
        $raiz = realpath(__DIR__ . '/../../src');
        self::assertIsString($raiz);
        $classes = [];
        $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($raiz, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterador as $arquivo) {
            if (! $arquivo instanceof \SplFileInfo || $arquivo->getExtension() !== 'php') {
                continue;
            }
            $relativo = substr($arquivo->getPathname(), strlen($raiz) + 1, -4);
            $nome = 'Andmarruda\\NfseNacional\\' . str_replace('/', '\\', $relativo);
            if (class_exists($nome) || interface_exists($nome) || enum_exists($nome)) {
                $classes[] = $nome;
            }
        }

        return $classes;
    }

    private static function temFloat(?ReflectionType $tipo): bool
    {
        if ($tipo instanceof ReflectionNamedType) {
            return in_array(strtolower($tipo->getName()), ['float', 'double'], true);
        }
        if ($tipo instanceof ReflectionUnionType) {
            foreach ($tipo->getTypes() as $parte) {
                if (self::temFloat($parte)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function test_nenhuma_assinatura_publica_usa_float(): void
    {
        $achados = [];

        foreach (self::classes() as $nome) {
            $reflexao = new ReflectionClass($nome);

            foreach ($reflexao->getProperties(\ReflectionProperty::IS_PUBLIC) as $propriedade) {
                if (self::temFloat($propriedade->getType())) {
                    $achados[] = "{$nome}::\${$propriedade->getName()}";
                }
            }

            foreach ($reflexao->getMethods(\ReflectionMethod::IS_PUBLIC) as $metodo) {
                if (self::temFloat($metodo->getReturnType())) {
                    $achados[] = "{$nome}::{$metodo->getName()}() retorno";
                }
                foreach ($metodo->getParameters() as $parametro) {
                    if (self::temFloat($parametro->getType())) {
                        $achados[] = "{$nome}::{$metodo->getName()}(\${$parametro->getName()})";
                    }
                }
            }
        }

        $this->assertSame([], $achados, "Uso de float em API pública:\n  - " . implode("\n  - ", $achados));
    }

    public function test_a_varredura_encontra_classes(): void
    {
        $this->assertNotEmpty(self::classes());
    }
}
