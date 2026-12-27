<?php

namespace Core\User\Http\Controllers\Web;

/**
 * OAuth2 Passport Server — a centralized, modular authorization server
 * implementing OAuth 2.0 and OpenID Connect specifications.
 *
 * Copyright (c) 2026 Elvis Yerel Roman Concha
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * Author: Elvis Yerel Roman Concha
 * Contact: yerel9212@yahoo.es
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */


use Core\User\Services\UserService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Http\Controllers\WebController;
use App\Services\SessionService;
use App\Transformers\Session\SessionTransformer;
use Core\User\Http\Requests\UserPersonalUpdateRequest;
use Core\User\Http\Requests\UserPersonalPasswordRequest;
use Laravel\Fortify\Features;

class UserController extends WebController
{

    /**
     * Construct
     * @param \Core\User\Services\UserService $userService
     */
    public function __construct(
        protected UserService $userService,
        protected SessionService $sessionService
    ) {
        parent::__construct();
    }

    /**
     * Show the form to updated information
     * @return \Inertia\Response
     */
    public function profile()
    {
        return Inertia::render("Web/Information", [
            'route' => route('user.profile'),
        ]);
    }

    /**
     * Update personal information for the user
     * @param \Core\User\Http\Requests\UserPersonalUpdateRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function personalInformation(UserPersonalUpdateRequest $request)
    {
        $this->userService->update($request->user()->id, $request->toArray());

        return redirect()->route('user.profile');
    }

    /**
     * Show the form to update password
     * @return \Inertia\Response
     */
    public function formToChangePassword()
    {
        return Inertia::render("Web/Password");
    }

    /**
     * Change password
     * @param \Core\User\Http\Requests\UserPersonalPasswordRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function changePassword(UserPersonalPasswordRequest $request)
    {
        $this->userService->updatePassword($request->user()->id, $request->toArray());

        $this->sessionService->closeAllSession();

        return redirect()->route('user.password');
    }


    /**
     * Show the form to type code 2fa
     * @return \Inertia\Response
     */
    public function twoFactor(Request $request)
    {

        $devices = transformCollection(
            $this->sessionService->searchForUser($request)->get(),
            SessionTransformer::class
        );

        // The passkeys settings panel should remain available for account management
        // whenever Fortify's passkeys feature is configured.
        $passkeysEnabled = Features::canManagePasskeys();
        $user = request()->user();

        // Load passkey credentials and the saved sign-in preference for the account security UI.
        return Inertia::render("Web/two-factor", [
            'devices' => $devices,
            'passkeysEnabled' => $passkeysEnabled,
            'passkeys' => $passkeysEnabled
                ? $user->passkeys()->latest()->get(['id', 'name', 'last_used_at', 'created_at'])
                : [],
            'passkeyOnlyLogin' => (bool) $user->passkey_only_login,
            'passkeyRoutes' => $passkeysEnabled ? [
                'registrationOptions' => route('passkey.registration-options'),
                'store' => route('passkey.store'),
                'destroy' => route('passkey.destroy', ['passkey' => '__passkey__']),
            ] : [],
        ]);
    }

    /**
     * Notification
     * @return \Inertia\Response
     */
    public function notifications()
    {
        return Inertia::render('Web/Notification');
    }
}
