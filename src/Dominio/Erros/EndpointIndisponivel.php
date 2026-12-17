<?php

declare(strict_types=1);

namespace Andmarruda\NfseNacional\Dominio\Erros;

/**
 * A base do endpoint é nula para o ambiente e a geração pedidos; a mensagem diz qual chave de configuração preencher.
 */
class EndpointIndisponivel extends ErroDeConfiguracao {}
