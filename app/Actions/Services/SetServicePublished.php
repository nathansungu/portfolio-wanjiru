<?php

namespace App\Actions\Services;

use App\Models\Service;

class SetServicePublished
{
    public function handle(Service $service, bool $published): void
    {
        $service->update(['is_published' => $published]);
    }
}
