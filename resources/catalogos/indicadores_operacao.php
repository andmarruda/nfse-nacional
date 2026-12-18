<?php

declare(strict_types=1);

// GERADO por tools/importar-catalogos a partir de planilha oficial. NÃO EDITE à mão.
// Catálogo: indicadores_operacao
// Fonte:   ANEXO_C-IndOp_IBSCBS-v1.01.xlsx
// Versão:  1.01
// SHA-256: 0f34500df82637d83cd05d76eb939cbc2a18651c9740f303fa36c48c57cb34bd

return [
    'cabecalho' => [
        'fonte' => 'ANEXO_C-IndOp_IBSCBS-v1.01.xlsx',
        'versao' => '1.01',
        'sha256' => '0f34500df82637d83cd05d76eb939cbc2a18651c9740f303fa36c48c57cb34bd',
    ],
    'itens' => [
        '020101' => ['descricao' => 'Execução de operações com bem imóvel, bem imaterial, inclusive direito, relacionado a bem imóvel', 'tipo' => 'Operação com bem imóvel, bem imaterial, inclusive direito, relacionada a bem imóvel', 'local' => 'Localidade do imóvel (1)'],
        '020201' => ['descricao' => 'Execução de serviços sobre bem imóvel', 'tipo' => 'Serviço prestado fisicamente sobre bem imóvel', 'local' => 'Localidade do imóvel (1)'],
        '020301' => ['descricao' => 'Execução dos serviços de administração e intermediação de bens imóveis', 'tipo' => 'Serviço de administração e intermediação de bem imóvel', 'local' => 'Localidade do imóvel (1)'],
        '030101' => ['descricao' => 'Execução de serviços diversos exclusivamente prestados fisicamente sobre a pessoa ou integralmente fruídos presencialmente por pessoa física (2)', 'tipo' => 'Serviço prestado fisicamente sobre a pessoa ou fruído presencialmente por pessoa física', 'local' => 'Estabelecimento do fornecedor'],
        '030102' => ['descricao' => 'Execução de serviços diversos exclusivamente prestados fisicamente sobre a pessoa ou integralmente fruídos presencialmente por pessoa física (2)', 'tipo' => 'Serviço prestado fisicamente sobre a pessoa ou fruído presencialmente por pessoa física', 'local' => 'Endereço do adquirente'],
        '030103' => ['descricao' => 'Execução de serviços diversos exclusivamente prestados fisicamente sobre a pessoa ou integralmente fruídos presencialmente por pessoa física (2)', 'tipo' => 'Serviço prestado fisicamente sobre a pessoa ou fruído presencialmente por pessoa física', 'local' => 'Endereço do destinatário'],
        '030104' => ['descricao' => 'Execução de serviços diversos exclusivamente prestados fisicamente sobre a pessoa ou integralmente fruídos presencialmente por pessoa física (2)', 'tipo' => 'Serviço prestado fisicamente sobre a pessoa ou fruído presencialmente por pessoa física', 'local' => 'Endereço diverso do fornecedor, adquirente ou destinatário'],
        '040101' => ['descricao' => 'Execução de serviços de planejamento, organização e administração de feiras, exposições, congressos, espetáculos, exibições e congêneres', 'tipo' => 'Serviço de planejamento, organização e administração de feiras, exposições, congressos, espetáculos, exibições e congêneres', 'local' => 'Local do Evento'],
        '050101' => ['descricao' => 'Execução de serviços diversos fisicamente prestados sobre bem móvel material', 'tipo' => 'Serviço prestado fisicamente sobre bem móvel material', 'local' => 'Estabelecimento do fornecedor'],
        '050102' => ['descricao' => 'Execução de serviços diversos fisicamente prestados sobre bem móvel material', 'tipo' => 'Serviço prestado fisicamente sobre bem móvel material', 'local' => 'Endereço do adquirente'],
        '050103' => ['descricao' => 'Execução de serviços diversos fisicamente prestados sobre bem móvel material', 'tipo' => 'Serviço prestado fisicamente sobre bem móvel material', 'local' => 'Endereço do destinatário'],
        '050104' => ['descricao' => 'Execução de serviços diversos fisicamente prestados sobre bem móvel material', 'tipo' => 'Serviço prestado fisicamente sobre bem móvel material', 'local' => 'Endereço diverso do fornecedor, adquirente ou destinatário'],
        '050201' => ['descricao' => 'Execução de serviços portuários', 'tipo' => 'Serviços portuários', 'local' => 'Local da prestação'],
        '060101' => ['descricao' => 'Execução de serviços de transporte de passageiros', 'tipo' => 'Serviço de transporte de passageiros', 'local' => 'Local de início do transporte'],
        '070101' => ['descricao' => 'Execução de serviços de transporte de carga', 'tipo' => 'Serviço de transporte de carga', 'local' => 'Endereço fornecido para entrega'],
        '070102' => ['descricao' => 'Execução de serviços de transporte de carga', 'tipo' => 'Serviço de transporte de carga', 'local' => 'Local da retirada'],
        '080101' => ['descricao' => 'Execução de serviços de exploração de via', 'tipo' => 'Serviço de exploração de via', 'local' => 'Local da prestação, correspondente à extensão da via explorada e proporcional ao território dos entes tributantes'],
        '100101' => ['descricao' => 'Execução de operações de cessão de espaço para prestação de serviços publicitários', 'tipo' => 'Cessão de espaço para prestação de serviços publicitários, em operações onerosas (4)', 'local' => 'Local do domicílio principal do adquirente (3)'],
        '100102' => ['descricao' => 'Execução de operações de cessão de espaço para prestação de serviços publicitários', 'tipo' => 'Cessão de espaço para prestação de serviços publicitários, em operações onerosas (4)', 'local' => 'Local do domicílio do destinatário, nos casos de adquirente residente ou domiciliado no exterior (5)(6)'],
        '100201' => ['descricao' => 'Execução de operações de cessão de espaço para prestação de serviços publicitários', 'tipo' => 'Cessão de espaço para prestação de serviços publicitários, em operações não onerosas (4)', 'local' => 'Local do domicílio principal do destinatário (6)'],
        '100301' => ['descricao' => 'Execução dos demais serviços em operações não especificadas anteriormente ou, nos serviços de que trata o inc. III, estes sejam, ainda que parcialmente, prestados à distância (2)', 'tipo' => 'Demais serviços, em operações onerosas', 'local' => 'Local do domicílio principal do adquirente (3)'],
        '100302' => ['descricao' => 'Execução dos demais serviços em operações não especificadas anteriormente ou, nos serviços de que trata o inc. III, estes sejam, ainda que parcialmente, prestados à distância (2)', 'tipo' => 'Demais serviços, em operações onerosas', 'local' => 'Local do domicílio do destinatário, nos casos de adquirente residente ou domiciliado no exterior (5)(6)'],
        '100401' => ['descricao' => 'Execução dos demais serviços em operações não especificadas anteriormente ou, nos serviços de que tratam o inc. III, estes sejam, ainda que parcialmente, prestados à distância', 'tipo' => 'Demais serviços, em operações não onerosas', 'local' => 'Local do domicílio principal do destinatário (6)'],
        '100501' => ['descricao' => 'Execução de demais operações não especificadas anteriormente com bens móveis imateriais, inclusive direitos', 'tipo' => 'Demais bens móveis imateriais, inclusive direitos, em operações onerosas', 'local' => 'Local do domicílio principal do adquirente (3)'],
        '100502' => ['descricao' => 'Execução de demais operações não especificadas anteriormente com bens móveis imateriais, inclusive direitos', 'tipo' => 'Demais bens móveis imateriais, inclusive direitos, em operações onerosas', 'local' => 'Local do domicílio do destinatário, nos casos de adquirente residente ou domiciliado no exterior (5)(6)'],
        '100601' => ['descricao' => 'Execução de demais operações não especificadas anteriormente com bens móveis imateriais, inclusive direitos', 'tipo' => 'Demais bens móveis imateriais, inclusive direitos, em operações não onerosas', 'local' => 'Local do domicílio principal do destinatário (6)'],
    ],
];
