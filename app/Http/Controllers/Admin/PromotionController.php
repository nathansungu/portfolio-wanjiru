<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Newsletter\DeleteCampaign;
use App\Actions\Newsletter\SaveCampaign;
use App\Actions\Newsletter\SaveLeadMagnet;
use App\Actions\Newsletter\SendCampaign;
use App\DTOs\Newsletter\CampaignData;
use App\DTOs\Newsletter\SubscriberData;
use App\DTOs\PageMeta;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OwnerActionRequest;
use App\Http\Requests\Admin\SaveCampaignRequest;
use App\Http\Requests\Admin\SaveLeadMagnetRequest;
use App\Http\Requests\Admin\SendCampaignRequest;
use App\Models\Campaign;
use App\Models\Subscriber;
use App\Services\LeadMagnet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    private const TABS = ['campaigns', 'subscribers', 'download'];

    /** One list at a time: `?tab=` picks campaigns (default), subscribers or the free download. */
    public function index(Request $request): Response
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'campaigns';
        $subscribers = $tab === 'subscribers' ? Subscriber::latest('id')->paginate(25)->withQueryString() : null;

        return Inertia::render('admin/promotions/index', [
            'tab' => $tab,
            'campaignCount' => Campaign::count(),
            'activeCount' => Subscriber::active()->count(),
            'campaigns' => $tab === 'campaigns' ? CampaignData::collect(Campaign::latest('id')->get()) : [],
            'subscribers' => $subscribers ? SubscriberData::collect($subscribers->items()) : [],
            'page' => $subscribers ? PageMeta::from($subscribers) : null,
            'magnet' => ['title' => app(LeadMagnet::class)->title()],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/promotions/form', ['campaign' => null]);
    }

    public function store(SaveCampaignRequest $request, SaveCampaign $action): RedirectResponse
    {
        $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draft saved.']);

        return redirect()->route('admin.promotions.index');
    }

    public function edit(Campaign $campaign): Response
    {
        abort_unless($campaign->isDraft(), 404);

        return Inertia::render('admin/promotions/form', ['campaign' => CampaignData::fromModel($campaign)]);
    }

    public function update(SaveCampaignRequest $request, Campaign $campaign, SaveCampaign $action): RedirectResponse
    {
        $action->handle($request->toData(), $campaign);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draft saved.']);

        return redirect()->route('admin.promotions.index');
    }

    public function send(SendCampaignRequest $request, Campaign $campaign, SendCampaign $action): RedirectResponse
    {
        $count = $action->handle($campaign);

        Inertia::flash('toast', $count === null
            ? ['type' => 'error', 'message' => 'This campaign was already sent.']
            : ['type' => 'success', 'message' => "Sending to {$count} subscribers."]);

        return back();
    }

    public function destroy(OwnerActionRequest $request, Campaign $campaign, DeleteCampaign $action): RedirectResponse
    {
        $action->handle($campaign);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Draft deleted.']);

        return back();
    }

    public function saveMagnet(SaveLeadMagnetRequest $request, SaveLeadMagnet $action): RedirectResponse
    {
        $action->handle($request->string('title')->toString(), $request->file('file'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Free download saved.']);

        return back();
    }

    public function removeMagnet(OwnerActionRequest $request, LeadMagnet $magnet): RedirectResponse
    {
        $magnet->remove();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Free download removed.']);

        return back();
    }
}
