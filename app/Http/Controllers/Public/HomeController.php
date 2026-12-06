<?php

namespace App\Http\Controllers\Public;

use App\DTOs\Blog\PostData;
use App\DTOs\SeoData;
use App\DTOs\Services\ServiceData;
use App\DTOs\Shop\BookData;
use App\DTOs\Site\AboutData;
use App\DTOs\Site\ExpertiseData;
use App\DTOs\Testimonials\TestimonialData;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Post;
use App\Models\Service;
use App\Models\Testimonial;
use App\Services\AvailabilityService;
use App\Services\ServicePricing;
use App\Support\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    /**
     * @return array{lead: string, photoUrl: string|null, photoSrcSet: string|null, bannerUrl: string|null, bannerSrcSet: string|null, stats: list<array{value: string, label: string}>, credentials: list<string>, steps: list<array{title: string, text: string}>}
     */
    private function about(): array
    {
        $about = AboutData::current();

        return ['lead' => $about->lead, 'photoUrl' => $about->photoUrl, 'photoSrcSet' => $about->photoSrcSet, 'bannerUrl' => $about->bannerUrl, 'bannerSrcSet' => $about->bannerSrcSet, 'steps' => config('about.steps'), 'stats' => $about->stats, 'credentials' => $about->credentials];
    }

    public function __invoke(Request $request, AvailabilityService $availability, ServicePricing $pricing): Response|RedirectResponse
    {
        // Signed-in users go straight to their own area: the landing page is for visitors.
        // "View site" (?preview=public) is the exception, so the owner can see what visitors see.
        if ($request->user() && $request->query('preview') !== 'public') {
            return redirect()->route('dashboard');
        }

        return Inertia::render('public/home', [
            'seo' => (new SeoData(config('app.name'), config('seo.description'), schema: [StructuredData::person(AboutData::current()->photoUrl, AboutData::current()->credentials)]))->toArray(),
            'expertise' => ExpertiseData::all(),
            'about' => $this->about(),
            'testimonials' => array_map(
                fn (TestimonialData $t) => $t->toArray(),
                TestimonialData::collect(Testimonial::published()->ordered()->limit(Testimonial::HOME_LIMIT)->get()),
            ),
            'services' => ServiceData::collect(Service::published()->ordered()->limit(3)->get(), withPrice: $pricing->isPublic()),
            // One featured toolkit at most: the home page sells consultations, the shop has its own page.
            'featuredBook' => ($book = Book::published()->latest('id')->first()) ? BookData::fromModel($book) : null,
            'posts' => PostData::collect(Post::published()->newest()->limit(6)->get()),
            'nextSlot' => ($slot = $availability->nextFreeSlot()) ? [
                'date' => $slot->format('Y-m-d'),
                'label' => $slot->format('D j M'),
                'time' => $slot->format('H:i'),
            ] : null,
        ]);
    }
}
