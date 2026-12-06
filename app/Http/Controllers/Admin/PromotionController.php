<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Newsletter\DeleteCampaign;
use App\Actions\Newsletter\DuplicateCampaign;
use App\Actions\Newsletter\SaveCampaign;
use App\Actions\Newsletter\SaveLeadMagnet;
use App\Actions\Newsletter\SendCampaign;
use App\Actions\Newsletter\SendCampaignTest;
use App\Actions\Newsletter\SendCampaignToNewSubscribers;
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

    private const SUBSCRIBER_STATUSES = ['pending', 'subscribed', 'unsubscribed'];

    /**
     * One list at a time: `?tab=` picks campaigns (default), subscribers or the free download.
     * Subscribers can be searched (`?q=`) and filtered by `?status=`.
     */
    public function index(Request $request): Response
    {
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'campaigns';
        $search = trim((string) $request->query('q', ''));
        $status = in_array($request->query('status'), self::SUBSCRIBER_STATUSES, true) ? $request->query('status') : null;

        $subscribers = $tab === 'subscribers'
            ? Subscriber::query()
                ->when($search !== '', fn ($q) => $q->where('email', 'like', '%'.addcslashes($search, '%_\\').'%'))
                ->when($status, fn ($q) => $q->withStatus($status))
                ->latest('id')
                ->paginate(25)
                ->withQueryString()
            : null;

        return Inertia::render('admin/promotions/index', [
            'tab' => $tab,
            'campaignCount' => Campaign::count(),
            'activeCount' => Subscriber::active()->count(),
            'campaigns' => $tab === 'campaigns' ? CampaignData::collect(Campaign::latest('id')->get(), withNewSubscribers: true) : [],
            'filters' => ['q' => $search, 'status' => $status],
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

    /** Read-only view of a draft (preview) or of exactly what was sent. */
    public function show(Campaign $campaign): Response
    {
        return Inertia::render('admin/promotions/show', [
            'campaign' => CampaignData::fromModel($campaign, withNewSubscribers: true),
            'activeCount' => Subscriber::active()->count(),
        ]);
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

    public function test(OwnerActionRequest $request, Campaign $campaign, SendCampaignTest $action): RedirectResponse
    {
        $action->handle($campaign, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Test sent to {$request->user()->email}."]);

        return back();
    }

    public function duplicate(OwnerActionRequest $request, Campaign $campaign, DuplicateCampaign $action): RedirectResponse
    {
        $copy = $action->handle($campaign);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Copied into a new draft. Review it, then send.']);

        return redirect()->route('admin.promotions.edit', $copy);
    }

    public function sendToNew(SendCampaignRequest $request, Campaign $campaign, SendCampaignToNewSubscribers $action): RedirectResponse
    {
        $count = $action->handle($campaign);

        Inertia::flash('toast', match (true) {
            $count === null => ['type' => 'error', 'message' => 'This campaign cannot be sent to new subscribers right now. Refresh and try again.'],
            $count === 0 => ['type' => 'info', 'message' => 'Nobody new has subscribed since it was sent.'],
            default => ['type' => 'success', 'message' => "Sending to {$count} new ".($count === 1 ? 'subscriber' : 'subscribers').'.'],
        });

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
