<?php

namespace App\Http\Controllers\Public;

use App\DTOs\SeoData;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class PrivacyController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/privacy', ['seo' => (new SeoData('Privacy policy', 'How personal data is collected, used and protected on this site, in line with the Kenya Data Protection Act.'))->toArray()]);
    }
}
