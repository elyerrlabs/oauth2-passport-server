<?php

namespace App\Http\Middleware;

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
 
use App\Repositories\Traits\Scopes;
use Illuminate\Support\Facades\Auth;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Contracts\ScopeAuthorizable;
use Laravel\Passport\Exceptions\AuthenticationException;
use Laravel\Passport\Exceptions\MissingScopeException;
use Laravel\Passport\Http\Middleware\ValidateToken;
use Laravel\Passport\Passport;

class CheckClientCredentials extends ValidateToken
{
    use Scopes;

    /**
     * Validate user or client credentials authorization.
     *
     * User tokens are authorized using the user's assigned scopes.
     * Client credentials tokens are authorized using their granted scopes.
     *
     * All required scopes must be available.
     *
     * @throws AuthenticationException
     * @throws MissingScopeException
     */
    protected function validate(ScopeAuthorizable $token, string ...$params): void
    {
        if (
            !$token instanceof AccessToken
            || !$token->client
            || $token->revoked
        ) {
            throw new AuthenticationException;
        }

        /*
         * User authorization
         */

        $user = $token->user;

        if ($user) {

            // Set the token owner as the current request user.
            Auth::setUser($user);

            // Administrators have top-level access.             
            if ($user->isAdmin()) {
                return;
            }

            // Retrieve the scopes assigned to the authenticated user.
            $userScopes = $this->scopes(true, false)->pluck('id')->toArray();

            // Every required scope must be assigned to the user.
            foreach ($params as $scope) {
                if (!in_array($scope, $userScopes, true)) {
                    throw new MissingScopeException($scope);
                }
            }

            return;
        }

        /*
         * Client Credentials authorization
         */

        if (!$token->client->hasGrantType('client_credentials')) {
            throw new AuthenticationException;
        }

        // Ensure all token scopes are registered in Passport.
        $availableScopes = Passport::scopeIds();

        if (!empty(array_diff($token->scopes, $availableScopes))) {
            throw new AuthenticationException;
        }

        // Every required scope must be granted to the client token.
        foreach ($params as $scope) {
            if ($token->cant($scope)) {
                throw new MissingScopeException($scope);
            }
        }
    }
}
