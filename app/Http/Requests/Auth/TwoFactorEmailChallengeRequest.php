<?php

namespace App\Http\Requests\Auth;

use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;

/**
 * The emailed-code option on Fortify's two-factor challenge. Extends Fortify's
 * request so the pending login (session `login.id`) and "remember me" are read
 * exactly as Fortify reads them.
 */
class TwoFactorEmailChallengeRequest extends TwoFactorLoginRequest
{
    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return ['code' => ['required', 'digits:6']];
    }

    public function code(): string
    {
        return $this->validated()['code'];
    }
}
