<?php

declare(strict_types=1);

use MauticPlugin\CouponBundle\EventListener\CouponSubscriber;
use MauticPlugin\CouponBundle\Integration\CouponIntegration;

return [
    
    'name'        => 'Mautic Couponing',
    'description' => 'Sending Coupon',
    'version'     => '1.0.1',
    'author'      => 'Permanent',

    'doctrine' => [
        'driver' => [
            'MauticPlugin\CouponBundle' => [ 
                'type' => 'attribute', 
                'prefix' => 'MauticPlugin\CouponBundle\Entity',
                'dir' => __DIR__.'/../Entity',
                'is_bundle' => false,
            ],
        ],
    ],

    'services' => [

        'events'  => [
            'mautic.coupon.campaign.subscriber' => [
                'class' => CouponSubscriber::class,
                'arguments' => [
                    '@doctrine.orm.entity_manager',
                    'mautic.helper.integration',
                    '@mautic.email.model.email'
                ],
            ],
        ],

        'integrations' => [
            'mautic.integration.coupon' => [
                'class'     => CouponIntegration::class,
                'arguments' => [
                    'event_dispatcher',
                    'mautic.helper.cache_storage',
                    'doctrine.orm.entity_manager',
                    'session',
                    'request_stack',
                    'router',
                    'translator',
                    'logger',
                    'mautic.helper.encryption',
                    'mautic.lead.model.lead',
                    'mautic.lead.model.company',
                    'mautic.helper.paths',
                    'mautic.core.model.notification',
                    'mautic.lead.model.field',
                    'mautic.plugin.model.integration_entity',
                    'mautic.lead.model.dnc',
                ],
            ],
        ],
        
    ],

    'routes' => [
        'main' => [
            'mautic_coupon_bundle_import_index' => [
                'path'       => '/couponing/imports',
                'controller' => 'MauticPlugin\CouponBundle\Controller\ImportController::indexAction',
            ],
        ],
    ],

    'menu' => [
        'main' => [
            'mautic.coupon.imports' => [
                'route'      => 'mautic_coupon_bundle_import_index',
                'label'      => 'Coupon Import',
                'iconClass'  => 'ri-archive-2-fill',
                'priority'   => 25,
            ],
        ],
    ],

];