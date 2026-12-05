<?php

namespace App\Http\Controllers\Public;

use App\DTOs\SeoData;
use App\DTOs\Site\AboutData;
use App\Http\Controllers\Controller;
use App\Support\StructuredData;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/about', [
            'seo' => (new SeoData('About Wanjiru', 'Meet Wanjiru Kamau, CPA(K): Nairobi auditor and financial advisor helping SMEs, SACCOs and NGOs understand their numbers and stay KRA compliant.', AboutData::current()->photoUrl, breadcrumbs: [['About', route('about')]], schema: [StructuredData::person(AboutData::current()->photoUrl, AboutData::current()->credentials)]))->toArray(),
            'about' => AboutData::current(),
        ]);
    }
}
