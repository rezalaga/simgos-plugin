<?php
return [
    'service_manager' => [
        'factories' => [
            \MonitoringOrderEresep\V1\Rest\OrderEresep\OrderEresepResource::class => \MonitoringOrderEresep\V1\Rest\OrderEresep\OrderEresepResourceFactory::class,
        ],
    ],
    'router' => [
        'routes' => [
            'monitoring-order-eresep.rest.order-eresep' => [
                'type' => 'Segment',
                'options' => [
                    'route' => '/monitoring/order-eresep[/:id]',
                    'defaults' => [
                        'controller' => 'MonitoringOrderEresep\\V1\\Rest\\OrderEresep\\Controller',
                    ],
                ],
            ],
        ],
    ],
    'api-tools-versioning' => [
        'uri' => [
            0 => 'monitoring-order-eresep.rest.order-eresep',
        ],
    ],
    'api-tools-rest' => [
        'MonitoringOrderEresep\\V1\\Rest\\OrderEresep\\Controller' => [
            'listener' => \MonitoringOrderEresep\V1\Rest\OrderEresep\OrderEresepResource::class,
            'route_name' => 'monitoring-order-eresep.rest.order-eresep',
            'route_identifier_name' => 'id',
            'collection_name' => 'order_eresep',
            'entity_http_methods' => [
                0 => 'GET',
            ],
            'collection_http_methods' => [
                0 => 'GET',
                1 => 'POST',
            ],
            'collection_query_whitelist' => [
                'TANGGAL_AWAL',
                'TANGGAL_AKHIR',
                'STATUS_MONITORING',
                'RUANGAN_ASAL',
                'RUANGAN_TUJUAN',
                'DPJP',
                'QUERY',
                'page',
                'start',
                'limit',
                'sort',
                'dir',
            ],
            'page_size' => 25,
            'page_size_param' => 'limit',
            'entity_class' => \MonitoringOrderEresep\V1\Rest\OrderEresep\OrderEresepEntity::class,
            'collection_class' => \MonitoringOrderEresep\V1\Rest\OrderEresep\OrderEresepCollection::class,
            'service_name' => 'OrderEresep',
        ],
    ],
    'api-tools-content-negotiation' => [
        'controllers' => [
            'MonitoringOrderEresep\\V1\\Rest\\OrderEresep\\Controller' => 'Json',
        ],
        'accept_whitelist' => [
            'MonitoringOrderEresep\\V1\\Rest\\OrderEresep\\Controller' => [
                0 => 'application/vnd.monitoring-order-eresep.v1+json',
                1 => 'application/hal+json',
                2 => 'application/json',
            ],
        ],
        'content_type_whitelist' => [
            'MonitoringOrderEresep\\V1\\Rest\\OrderEresep\\Controller' => [
                0 => 'application/vnd.monitoring-order-eresep.v1+json',
                1 => 'application/json',
            ],
        ],
    ],
    'api-tools-hal' => [
        'metadata_map' => [
            \MonitoringOrderEresep\V1\Rest\OrderEresep\OrderEresepEntity::class => [
                'entity_identifier_name' => 'NOMOR',
                'route_name' => 'monitoring-order-eresep.rest.order-eresep',
                'route_identifier_name' => 'id',
                'hydrator' => \Laminas\Hydrator\ArraySerializableHydrator::class,
            ],
            \MonitoringOrderEresep\V1\Rest\OrderEresep\OrderEresepCollection::class => [
                'entity_identifier_name' => 'NOMOR',
                'route_name' => 'monitoring-order-eresep.rest.order-eresep',
                'route_identifier_name' => 'id',
                'is_collection' => true,
            ],
        ],
    ],
];
