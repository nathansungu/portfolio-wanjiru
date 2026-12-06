<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Clients\CreateClient;
use App\DTOs\Clients\ClientData;
use App\DTOs\PageMeta;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClientRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->where('role', UserRole::Client)
            ->when($search !== '', fn ($q) => $q->search($search))
            ->withCount(['orders', 'serviceRequests', 'appointments'])
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('admin/users/index', [
            'users' => ClientData::collect($users->items()),
            'page' => PageMeta::from($users),
            'search' => $search,
        ]);
    }

    public function store(StoreClientRequest $request, CreateClient $action): RedirectResponse
    {
        $user = $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Added {$user->name}. They have been emailed an invite to set their password."]);

        return back();
    }
}
