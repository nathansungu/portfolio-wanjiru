<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Site\RemoveBannerPhoto;
use App\Actions\Site\RemoveProfilePhoto;
use App\Actions\Site\SaveAbout;
use App\DTOs\Site\AboutData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RemoveBannerPhotoRequest;
use App\Http\Requests\Admin\RemoveProfilePhotoRequest;
use App\Http\Requests\Admin\SaveAboutRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AboutController extends Controller
{
    public function edit(): Response
    {
        $about = AboutData::current();

        return Inertia::render('admin/about', [
            'about' => [
                'lead' => $about->lead,
                'story' => implode("\n\n", $about->story),
                'credentials' => $about->credentials,
                'stats' => $about->stats,
                'photoUrl' => $about->photoUrl,
                'bannerUrl' => $about->bannerUrl,
            ],
        ]);
    }

    public function update(SaveAboutRequest $request, SaveAbout $action): RedirectResponse
    {
        $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'About page saved.']);

        return back();
    }

    public function destroyPhoto(RemoveProfilePhotoRequest $request, RemoveProfilePhoto $action): RedirectResponse
    {
        $action->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Photo removed.']);

        return back();
    }

    public function destroyBanner(RemoveBannerPhotoRequest $request, RemoveBannerPhoto $action): RedirectResponse
    {
        $action->handle();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Banner photo removed.']);

        return back();
    }
}
