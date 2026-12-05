<?php

namespace App\Actions\Services;

use App\DTOs\Services\SaveServiceData;
use App\Models\Service;
use App\Services\UniqueSlug;

class SaveService
{
    public function __construct(private UniqueSlug $slugs) {}

    /**
     * Creates a service, or updates one. The slug is generated once and then
     * left alone so public URLs stay stable.
     */
    public function handle(SaveServiceData $data, ?Service $service = null): Service
    {
        $attributes = [
            'name' => $data->name,
            'description' => $data->description,
            'price_kes' => $data->priceKes,
            'turnaround' => $data->turnaround,
            'inclusions' => $data->inclusions,
            'is_published' => $data->published,
        ];

        if ($service) {
            $service->update($attributes);

            return $service;
        }

        return Service::create($attributes + [
            'slug' => $this->slugs->for($data->name, Service::class, 'service'),
            'sort_order' => (int) Service::max('sort_order') + 1,
        ]);
    }
}
