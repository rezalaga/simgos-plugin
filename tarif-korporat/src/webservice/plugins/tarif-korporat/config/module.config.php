<?php
return [
    'service_manager' => [
        'factories' => [
            \TarifKorporat\V1\Rest\GrupTarif\GrupTarifResource::class => \TarifKorporat\V1\Rest\GrupTarif\GrupTarifResourceFactory::class,
            \TarifKorporat\V1\Rest\Tindakan\TindakanResource::class => \TarifKorporat\V1\Rest\Tindakan\TindakanResourceFactory::class,
            \TarifKorporat\V1\Rest\Invoice\InvoiceResource::class => \TarifKorporat\V1\Rest\Invoice\InvoiceResourceFactory::class,
        ],
    ],
    'router' => [
        'routes' => [
            'tarif-korporat.rest.grup-tarif' => [
                'type' => 'Segment',
                'options' => [
                    'route' => '/tarif-korporat/grup-tarif[/:id]',
                    'defaults' => [
                        'controller' => 'TarifKorporat\\V1\\Rest\\GrupTarif\\Controller',
                    ],
                ],
            ],
            'tarif-korporat.rest.tindakan' => [
                'type' => 'Segment',
                'options' => [
                    'route' => '/tarif-korporat/tindakan[/:id]',
                    'defaults' => [
                        'controller' => 'TarifKorporat\\V1\\Rest\\Tindakan\\Controller',
                    ],
                ],
            ],
            'tarif-korporat.rest.invoice' => [
                'type' => 'Segment',
                'options' => [
                    'route' => '/tarif-korporat/invoice[/:id]',
                    'defaults' => [
                        'controller' => 'TarifKorporat\\V1\\Rest\\Invoice\\Controller',
                    ],
                ],
            ],
        ],
    ],
    'api-tools-versioning' => [
        'uri' => [
            0 => 'tarif-korporat.rest.grup-tarif',
            1 => 'tarif-korporat.rest.tindakan',
            2 => 'tarif-korporat.rest.invoice',
        ],
    ],
    'api-tools-rest' => [
        'TarifKorporat\\V1\\Rest\\GrupTarif\\Controller' => [
            'listener' => \TarifKorporat\V1\Rest\GrupTarif\GrupTarifResource::class,
            'route_name' => 'tarif-korporat.rest.grup-tarif',
            'route_identifier_name' => 'id',
            'collection_name' => 'grup_tarif',
            'entity_http_methods' => ['GET', 'PUT', 'DELETE'],
            'collection_http_methods' => ['GET', 'POST'],
            'collection_query_whitelist' => [
                'TYPE', 'GRUP_TARIF_ID', 'QUERY', 'STATUS', 'page', 'start', 'limit', 'sort', 'dir',
            ],
            'page_size' => 25,
            'page_size_param' => 'limit',
            'entity_class' => \TarifKorporat\V1\Rest\GrupTarif\GrupTarifEntity::class,
            'collection_class' => \TarifKorporat\V1\Rest\GrupTarif\GrupTarifCollection::class,
            'service_name' => 'GrupTarif',
        ],
        'TarifKorporat\\V1\\Rest\\Tindakan\\Controller' => [
            'listener' => \TarifKorporat\V1\Rest\Tindakan\TindakanResource::class,
            'route_name' => 'tarif-korporat.rest.tindakan',
            'route_identifier_name' => 'id',
            'collection_name' => 'tindakan',
            'entity_http_methods' => ['GET', 'PUT', 'DELETE'],
            'collection_http_methods' => ['GET', 'POST'],
            'collection_query_whitelist' => [
                'TYPE', 'GRUP_TARIF_ID', 'KELAS', 'JENIS', 'APPROVAL_STATUS', 'QUERY', 'page', 'start', 'limit', 'sort', 'dir',
            ],
            'page_size' => 25,
            'page_size_param' => 'limit',
            'entity_class' => \TarifKorporat\V1\Rest\Tindakan\TindakanEntity::class,
            'collection_class' => \TarifKorporat\V1\Rest\Tindakan\TindakanCollection::class,
            'service_name' => 'Tindakan',
        ],
        'TarifKorporat\\V1\\Rest\\Invoice\\Controller' => [
            'listener' => \TarifKorporat\V1\Rest\Invoice\InvoiceResource::class,
            'route_name' => 'tarif-korporat.rest.invoice',
            'route_identifier_name' => 'id',
            'collection_name' => 'invoice',
            'entity_http_methods' => ['GET', 'PUT'],
            'collection_http_methods' => ['GET', 'POST'],
            'collection_query_whitelist' => [
                'TYPE', 'PENJAMIN', 'GRUP_TARIF_ID', 'STATUS', 'TANGGAL_AWAL', 'TANGGAL_AKHIR', 'NOPEN', 'INVOICE_ID', 'QUERY', 'page', 'start', 'limit', 'sort', 'dir',
            ],
            'page_size' => 25,
            'page_size_param' => 'limit',
            'entity_class' => \TarifKorporat\V1\Rest\Invoice\InvoiceEntity::class,
            'collection_class' => \TarifKorporat\V1\Rest\Invoice\InvoiceCollection::class,
            'service_name' => 'Invoice',
        ],
    ],
    'api-tools-content-negotiation' => [
        'controllers' => [
            'TarifKorporat\\V1\\Rest\\GrupTarif\\Controller' => 'Json',
            'TarifKorporat\\V1\\Rest\\Tindakan\\Controller' => 'Json',
            'TarifKorporat\\V1\\Rest\\Invoice\\Controller' => 'Json',
        ],
        'accept_whitelist' => [
            'TarifKorporat\\V1\\Rest\\GrupTarif\\Controller' => ['application/vnd.tarif-korporat.v1+json', 'application/hal+json', 'application/json'],
            'TarifKorporat\\V1\\Rest\\Tindakan\\Controller' => ['application/vnd.tarif-korporat.v1+json', 'application/hal+json', 'application/json'],
            'TarifKorporat\\V1\\Rest\\Invoice\\Controller' => ['application/vnd.tarif-korporat.v1+json', 'application/hal+json', 'application/json'],
        ],
        'content_type_whitelist' => [
            'TarifKorporat\\V1\\Rest\\GrupTarif\\Controller' => ['application/vnd.tarif-korporat.v1+json', 'application/json'],
            'TarifKorporat\\V1\\Rest\\Tindakan\\Controller' => ['application/vnd.tarif-korporat.v1+json', 'application/json'],
            'TarifKorporat\\V1\\Rest\\Invoice\\Controller' => ['application/vnd.tarif-korporat.v1+json', 'application/json'],
        ],
    ],
    'api-tools-hal' => [
        'metadata_map' => [
            \TarifKorporat\V1\Rest\GrupTarif\GrupTarifEntity::class => [
                'entity_identifier_name' => 'ID',
                'route_name' => 'tarif-korporat.rest.grup-tarif',
                'route_identifier_name' => 'id',
                'hydrator' => \Laminas\Hydrator\ArraySerializableHydrator::class,
            ],
            \TarifKorporat\V1\Rest\GrupTarif\GrupTarifCollection::class => [
                'entity_identifier_name' => 'ID',
                'route_name' => 'tarif-korporat.rest.grup-tarif',
                'route_identifier_name' => 'id',
                'is_collection' => true,
            ],
            \TarifKorporat\V1\Rest\Tindakan\TindakanEntity::class => [
                'entity_identifier_name' => 'ID',
                'route_name' => 'tarif-korporat.rest.tindakan',
                'route_identifier_name' => 'id',
                'hydrator' => \Laminas\Hydrator\ArraySerializableHydrator::class,
            ],
            \TarifKorporat\V1\Rest\Tindakan\TindakanCollection::class => [
                'entity_identifier_name' => 'ID',
                'route_name' => 'tarif-korporat.rest.tindakan',
                'route_identifier_name' => 'id',
                'is_collection' => true,
            ],
            \TarifKorporat\V1\Rest\Invoice\InvoiceEntity::class => [
                'entity_identifier_name' => 'ID',
                'route_name' => 'tarif-korporat.rest.invoice',
                'route_identifier_name' => 'id',
                'hydrator' => \Laminas\Hydrator\ArraySerializableHydrator::class,
            ],
            \TarifKorporat\V1\Rest\Invoice\InvoiceCollection::class => [
                'entity_identifier_name' => 'ID',
                'route_name' => 'tarif-korporat.rest.invoice',
                'route_identifier_name' => 'id',
                'is_collection' => true,
            ],
        ],
    ],
];
