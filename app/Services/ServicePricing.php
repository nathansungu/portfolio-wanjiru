<?php

namespace App\Services;

/**
 * Whether service prices are shown to visitors and clients. Off until the owner
 * switches it on (admin Services page). The owner always sees prices, and
 * requests still snapshot the price for her records either way.
 */
class ServicePricing
{
    private const KEY = 'services.show_prices';

    public function __construct(private SiteSettings $settings) {}

    public function isPublic(): bool
    {
        return $this->settings->get(self::KEY) === '1';
    }

    public function setPublic(bool $public): void
    {
        $this->settings->set(self::KEY, $public ? '1' : '0');
    }
}
