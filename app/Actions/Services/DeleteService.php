<?php

namespace App\Actions\Services;

use App\Models\Service;

class DeleteService
{
    /** Soft delete: existing requests keep their snapshot and link. */
    public function handle(Service $service): void
    {
        $service->delete();
    }
}
