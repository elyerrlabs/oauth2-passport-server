<?php
namespace App\Models\OAuth\Bridge;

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

use DateTime; 
use Laravel\Passport\Passport;
use Laravel\Passport\Events\AccessTokenCreated; 
use League\OAuth2\Server\Entities\AccessTokenEntityInterface;

class AccessTokenRepository extends \OpenIDConnect\Repositories\AccessTokenRepository
{

    /**
     * {@inheritdoc}
     */
    public function persistNewAccessToken(AccessTokenEntityInterface $accessTokenEntity): void
    {
        // Retrieve the client id of the token 
        $clientId = $accessTokenEntity->getClient()->getIdentifier();

        // Generate data to create token
        $data = [
            'id' => $accessTokenEntity->getIdentifier(),
            // Client credentials tokens have no resource owner. The League
            // entity can return an empty string here, but PostgreSQL UUID
            // columns require NULL for an absent user identifier.
            'user_id' => $accessTokenEntity->getUserIdentifier() ?: null,
            'client_id' => $clientId,
            'revoked' => false,
            'created_at' => new DateTime,
            'updated_at' => new DateTime,
            'expires_at' => $accessTokenEntity->getExpiryDateTime(),
        ];
 
        // Checking api key only personal access token
        if (in_array('personal_access', $accessTokenEntity->getClient()->grantTypes)) {
            $data['scopes'] = $accessTokenEntity->getScopes();
        } else {
            $data['scopes'] = [];
        }

        Passport::token()->forceFill($data)->save();

        // Dispatch token
       /* $this->events->dispatch(new AccessTokenCreated(
            $accessTokenEntity->getIdentifier(),
            $accessTokenEntity->getUserIdentifier(),
            $accessTokenEntity->getClient()->getIdentifier()
        ));*/
    }
}
