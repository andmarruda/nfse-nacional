<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Enums;

/**
 * Regime de apuração dos tributos para ME/EPP que ultrapassou sublimite ou limite do Simples Nacional.
 *
 * XSD: `TSRegimeApuracaoSimpNac` (campo `prest.regTrib.regApTribSN`). O valor é o código oficial; o teste compara com as
 * enumerações dos metadados de todos os leiautes.
 */
enum RegimeApuracaoSimplesNacional: string
{
    case FederaisEMunicipalPeloSimples = '1';
    case IssqnForaDoSimples = '2';
    case TodosForaDoSimples = '3';

    public function descricao(): string
    {
        return match ($this) {
            self::FederaisEMunicipalPeloSimples => 'Tributos federais e municipal apurados pelo Simples Nacional',
            self::IssqnForaDoSimples => 'Tributos federais pelo Simples Nacional e ISSQN por fora, conforme a legislação municipal',
            self::TodosForaDoSimples => 'Tributos federais e municipal por fora do Simples Nacional, conforme a legislação de cada tributo',
        };
    }
}
