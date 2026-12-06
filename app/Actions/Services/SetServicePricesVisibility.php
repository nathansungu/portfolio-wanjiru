<?php

namespace App\Actions\Services;

use App\Services\ServicePricing;

class SetServicePricesVisibility
{
    public function __construct(private ServicePricing $pricing) {}

    public function handle(bool $public): void
    {
        $this->pricing->setPublic($public);
    }
}
