<?php

namespace App\Transformers\OAuth;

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

use Illuminate\Support\Facades\Route;
use App\Models\OAuth\Client;
use League\Fractal\TransformerAbstract;

class ClientTransformer extends TransformerAbstract
{
    /**
     * List of resources to automatically include
     *
     * @var array
     */
    protected array $defaultIncludes = [
        //
    ];

    /**
     * List of resources possible to include
     *
     * @var array
     */
    protected array $availableIncludes = [
        //
    ];

    /**
     * A Fractal transformer.
     *
     * @return array
     */
    public function transform(Client $client)
    {
        return [
            "id" => $client->id,
            "name" => $client->name,
            "secret" => $client->plainSecret ?: $client->secret,
            "confidential" => $client->secret ? true : false,
            "enable_device_flow" => $client->hasGrantType("urn:ietf:params:oauth:grant-type:device_code") ? true : false,
            "provider" => $client->provider,
            "redirect_uris" => $client->redirect_uris,
            "redirect" => implode(", ", $client->redirect_uris),
            "grant_types" => implode(", ", $client->grant_types),
            "discovery_uri" => $client->openid_connect_configuration,
            "revoked" => $client->revoked,
            "created_at" => format_date($client->created_at),
            "updated_at" => format_date($client->updated_at),
            'links' => [
                'index' => Route::has('passport.clients.index') ? route('passport.clients.index') : '',
                'store' => route('passport.clients.store'),
                'update' => route('passport.clients.update', ['client_id' => $client->id]),
                'destroy' => route('passport.clients.destroy', ['client_id' => $client->id])
            ]
        ];
    }

    /**
     * Transform the original attribute
     * @param mixed $index
     * @return string|null
     */
    public static function getOriginalAttributes($index)
    {
        $attributes = [
            "id" => "id",
            "user_id" => "user_id",
            "name" => "name",
            "provider" => "provider",
            "redirect" => "redirect",
            "personal_access_client" => "personal_access_client",
            "password_client" => "password_client",
            "revoked" => "revoked",
            "created_at" => "created_at",
            "updated_at" => "updated_at",
        ];

        return isset($attributes[$index]) ? $attributes[$index] : null;
    }

}
