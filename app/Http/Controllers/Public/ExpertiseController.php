<?php

namespace App\Http\Controllers\Public;

use App\DTOs\SeoData;
use App\DTOs\Services\ServiceData;
use App\DTOs\Site\AboutData;
use App\DTOs\Site\ExpertiseData;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Services\ServicePricing;
use Inertia\Inertia;
use Inertia\Response;

class ExpertiseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('public/expertise/index', [
            'seo' => (new SeoData('Expertise', 'Audit and assurance, tax advisory, financial advisory and risk and internal controls for Kenyan businesses.'))->toArray(),
            'expertise' => ExpertiseData::all(),
            'steps' => config('about.steps'),
            'banner' => self::banner(),
        ]);
    }

    public function show(string $slug, ServicePricing $pricing): Response
    {
        $area = ExpertiseData::find($slug);

        abort_if($area === null, 404);

        $slugs = ExpertiseData::serviceSlugs($slug);
        $services = Service::published()->whereIn('slug', $slugs)->get()
            ->sortBy(fn (Service $s) => array_search($s->slug, $slugs, true))
            ->values();

        return Inertia::render('public/expertise/show', [
            'seo' => (new SeoData($area->title, $area->summary, breadcrumbs: [['Expertise', route('expertise.index')], [$area->title, route('expertise.show', $area->slug)]]))->toArray(),
            'area' => $area,
            'services' => ServiceData::collect($services, withPrice: $pricing->isPublic()),
            'others' => array_values(array_filter(ExpertiseData::all(), fn (ExpertiseData $e) => $e->slug !== $slug)),
            'banner' => self::banner(),
        ]);
    }

    /** @return array{url: string|null, srcSet: string|null} the owner's banner photo for the closing call to action */
    private static function banner(): array
    {
        $about = AboutData::current();

        return ['url' => $about->bannerUrl, 'srcSet' => $about->bannerSrcSet];
    }
}
