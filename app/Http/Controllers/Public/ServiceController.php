<?php

namespace App\Http\Controllers\Public;

use App\DTOs\SeoData;
use App\DTOs\Services\ServiceData;
use App\DTOs\Services\ServiceRequestData;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\ServicePricing;
use App\Support\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServiceController extends Controller
{
    public function index(ServicePricing $pricing): Response
    {
        return Inertia::render('public/services/index', [
            'seo' => (new SeoData('Services', 'Accounting, tax and audit services for Kenyan businesses. Request online and track progress in your portal.'))->toArray(),
            'services' => ServiceData::collect(Service::published()->ordered()->get(), withPrice: $pricing->isPublic()),
        ]);
    }

    public function show(Request $request, Service $service, ServicePricing $pricing): Response
    {
        $withPrice = $pricing->isPublic();

        abort_unless($service->is_published, 404);

        $open = $request->user()?->serviceRequests()
            ->with('user')
            ->where('service_id', $service->id)
            ->where('status', '!=', RequestStatus::Completed)
            ->latest()
            ->first();

        return Inertia::render('public/services/show', [
            'seo' => (new SeoData($service->name, $service->description, breadcrumbs: [['Services', route('services.index')], [$service->name, route('services.show', $service)]], schema: [StructuredData::service($service, $withPrice)]))->toArray(),
            'service' => ServiceData::fromModel($service, $withPrice),
            'openRequest' => $open ? ServiceRequestData::fromModel($open, $withPrice) : null,
        ]);
    }

    /**
     * Target of the "Log in to request" button. Behind `auth`, so guests are
     * sent to log in and then returned here, which lands them on the service.
     */
    public function start(Service $service): RedirectResponse
    {
        return redirect()->route('services.show', $service);
    }
}
