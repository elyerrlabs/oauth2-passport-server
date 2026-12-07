<?php

namespace App\Services;

use App\Models\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;

class PasskeyOnlyLoginService
{
    /**
     * Save the user's passkey-only preference after confirming passkey support is available.
     */
    public function update(Auth $user, bool $enabled): void
    {
        if ($enabled && (! Features::canManagePasskeys() || ! $user->passkeys()->exists())) {
            throw ValidationException::withMessages([
                'passkey_only_login' => [__('Register at least one passkey before requiring passkey sign-in.')],
            ]);
        }

        $user->forceFill(['passkey_only_login' => $enabled])->save();
    }

    /**
     * Turn off password-only login if deleting a passkey leaves the user without credentials.
     */
    public function disableIfNoPasskeys(Auth $user): void
    {
        if ($user->passkey_only_login && ! $user->passkeys()->exists()) {
            $user->forceFill(['passkey_only_login' => false])->save();
        }
    }

    /**
     * Delete only the authenticated user's passkey and clear passkey-only login atomically
     * when it was their last passkey.
     */
    public function removePasskey(Auth $user, \Laravel\Passkeys\Passkey $passkey): void
    {
        abort_unless($passkey->user_id === $user->getKey(), 403);

        DB::transaction(function () use ($user, $passkey) {
            $passkey->delete();

            if (! $user->passkeys()->exists()) {
                $user->forceFill(['passkey_only_login' => false])->save();
            }
        });

        \Laravel\Passkeys\Events\PasskeyDeleted::dispatch($user, $passkey);
    }

    /**
     * Read the persisted preference used by the password authentication pipeline.
     */
    public function enabledFor(Auth $user): bool
    {
        return (bool) $user->passkey_only_login;
    }
}
