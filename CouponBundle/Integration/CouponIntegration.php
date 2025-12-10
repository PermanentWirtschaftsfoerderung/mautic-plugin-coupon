<?php

namespace MauticPlugin\CouponBundle\Integration;

use Mautic\PluginBundle\Integration\AbstractIntegration;

class CouponIntegration extends AbstractIntegration
{
    
    public const DISPLAY_NAME = 'Permanent Couponing';

    public function getName()
    {
        return 'Coupon';
    }

    public function getDisplayName(): string
    {
        return self::DISPLAY_NAME;
    }

    public function getIcon(): string
    {
        return 'plugins/CouponBundle/Assets/img/icon.png';
    }


    public function getAuthenticationType()
    {
        return 'none';
    }

    public function getRequiredKeyFields()
    {
        return [
            'apikey' => 'mautic.integration.coupon.apikey',
        ];
    }

    public function shouldAutoUpdate()
    {
        $featureSettings = $this->getKeys();

        return (isset($featureSettings['auto_update'])) ? (bool) $featureSettings['auto_update'] : false;
    }



}
