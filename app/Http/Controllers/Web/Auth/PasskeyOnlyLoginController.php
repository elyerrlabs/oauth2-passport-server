<?php

namespace App\Http\Controllers\Web\Auth;

use App\Http\Requests\UpdatePasskeyOnlyLoginRequest;
use Illuminate\Http\Request;
use App\Services\PasskeyOnlyLoginService;
use Illuminate\Http\JsonResponse;
use Laravel\Passkeys\Passkey;
use Laravel\Passkeys\Contracts\PasskeyDeletedResponse;

class PasskeyOnlyLoginController
{
    /**
     * Persist the authenticated user's passkey-only login preference.
     */
    public function update(UpdatePasskeyOnlyLoginRequest $request, PasskeyOnlyLoginService $service): JsonResponse
    {
        $user = $request->user();
        $service->update($user, $request->boolean('enabled'));

        return response()->json(['enabled' => $service->enabledFor($user)]);
    }

    /**
     * Remove one of the authenticated user's passkeys and return Fortify's standard response.
     */
    public function destroy(Request $request, Passkey $passkey, PasskeyOnlyLoginService $service): PasskeyDeletedResponse
    {
        $service->removePasskey($request->user(), $passkey);

        return app(PasskeyDeletedResponse::class);
    }
}
