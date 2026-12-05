<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Testimonials\DeleteTestimonial;
use App\Actions\Testimonials\MoveTestimonial;
use App\Actions\Testimonials\SaveTestimonial;
use App\Actions\Testimonials\SetTestimonialPublished;
use App\DTOs\Testimonials\TestimonialData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MoveTestimonialRequest;
use App\Http\Requests\Admin\OwnerActionRequest;
use App\Http\Requests\Admin\SaveTestimonialRequest;
use App\Http\Requests\Admin\SetTestimonialPublishedRequest;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TestimonialController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/testimonials/index', [
            'testimonials' => array_map(
                fn (TestimonialData $t) => $t->toArray(),
                TestimonialData::collect(Testimonial::ordered()->get()),
            ),
            'homeLimit' => Testimonial::HOME_LIMIT,
        ]);
    }

    public function store(SaveTestimonialRequest $request, SaveTestimonial $action): RedirectResponse
    {
        $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Testimonial added.']);

        return back();
    }

    public function update(SaveTestimonialRequest $request, Testimonial $testimonial, SaveTestimonial $action): RedirectResponse
    {
        $action->handle($request->toData(), $testimonial);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Testimonial saved.']);

        return back();
    }

    public function publish(SetTestimonialPublishedRequest $request, Testimonial $testimonial, SetTestimonialPublished $action): RedirectResponse
    {
        $action->handle($testimonial, $request->published());

        Inertia::flash('toast', ['type' => 'success', 'message' => $request->published() ? 'Shown on the home page.' : 'Hidden from the home page.']);

        return back();
    }

    public function move(MoveTestimonialRequest $request, Testimonial $testimonial, MoveTestimonial $action): RedirectResponse
    {
        $action->handle($testimonial, $request->direction());

        return back();
    }

    public function destroy(OwnerActionRequest $request, Testimonial $testimonial, DeleteTestimonial $action): RedirectResponse
    {
        $action->handle($testimonial);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Testimonial deleted.']);

        return back();
    }
}
