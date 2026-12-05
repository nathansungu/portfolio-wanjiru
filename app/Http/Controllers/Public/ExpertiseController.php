<?php

namespace App\Http\Controllers\Public;

use App\DTOs\SeoData;
use App\DTOs\Site\ExpertiseData;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class ExpertiseController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('public/expertise/index', [
            'seo' => (new SeoData('Expertise', 'Audit and assurance, tax advisory, financial advisory and risk and internal controls for Kenyan businesses.'))->toArray(),
            'expertise' => ExpertiseData::all(),
        ]);
    }

    public function show(string $slug): Response
    {
        $area = ExpertiseData::find($slug);

        abort_if($area === null, 404);

        return Inertia::render('public/expertise/show', [
            'seo' => (new SeoData($area->title, $area->summary, breadcrumbs: [['Expertise', route('expertise.index')], [$area->title, route('expertise.show', $area->slug)]]))->toArray(),
            'area' => $area,
        ]);
    }
}
