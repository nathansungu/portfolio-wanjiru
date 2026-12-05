<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SendEmailTwoFactorCode;
use App\Actions\Auth\VerifyEmailTwoFactor;
use App\Http\Controllers\Controller;
use App\Http\Middleware\RequireEmailTwoFactor;
use App\Http\Requests\Auth\EmailTwoFactorRequest;
use App\Services\EmailTwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EmailTwoFactorController extends Controller
{
    public function show(Request $request, EmailTwoFactor $codes, SendEmailTwoFactorCode $send): Response|RedirectResponse
    {
        $user = $request->user();

        if ($request->session()->get(RequireEmailTwoFactor::SESSION_KEY) === $user->id) {
            return redirect()->intended(route('dashboard'));
        }

        if (! $codes->hasPendingCode($user)) {
            $send->handle($user);
        }

        return Inertia::render('auth/email-two-factor', [
            'email' => $this->mask($user->email),
        ]);
    }

    public function verify(EmailTwoFactorRequest $request, VerifyEmailTwoFactor $action): RedirectResponse
    {
        $action->handle($request, $request->user(), $request->code());

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request, SendEmailTwoFactorCode $send): RedirectResponse
    {
        $sent = $send->handle($request->user());

        Inertia::flash('toast', $sent
            ? ['type' => 'success', 'message' => 'A new code is on its way.']
            : ['type' => 'info', 'message' => 'Please wait a minute before asking for another code.']);

        return back();
    }

    private function mask(string $email): string
    {
        [$name, $domain] = explode('@', $email);

        return Str::substr($name, 0, 2).str_repeat('*', max(1, strlen($name) - 2)).'@'.$domain;
    }
}
