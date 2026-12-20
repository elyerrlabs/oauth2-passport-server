<?php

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

use App\Http\Controllers\Api\Public\CountriesController;
use App\Http\Controllers\Api\Credentials\ValidationController;
use App\Http\Controllers\Api\Public\LocaleController;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Controllers\AccessTokenController;
use Laravel\Passport\Http\Controllers\DeviceCodeController;

Route:: as('api.')->group(function () {

    /**
     * Gateways to grant access
     */
    Route::group(
        [
            'prefix' => 'gateway',
            'as' => 'gateway.',
            'middleware' => ['throttle:system:general:gateway']
        ],
        function () {

            Route::get('/check-authentication', [ValidationController::class, 'checkAuthentication'])->name('check.auth');
            Route::get('/check-any-scope', [ValidationController::class, 'checkAnyScope'])->name('check.any_scope');
            Route::get('/check-all-scopes', [ValidationController::class, 'checkAllScopes'])->name('check.all_scopes');
            Route::get('/check-client-credentials', [ValidationController::class, 'checkClientCredentials'])->name('check.client_credentials');
            Route::get('/check-token', [ValidationController::class, 'checkToken'])->name('check.token');
            Route::get('/user', [ValidationController::class, 'user'])->name('user.info');
            Route::get('/access', [ValidationController::class, 'access'])->name('user.scopes');
        }
    );

    /**
     * Oauth Routes to get credentials
     */
    Route::group([
        'prefix' => 'oauth',
        'as' => 'oauth.',
        'middleware' => ['throttle:system:general:token']
    ], function () {
        Route::post('/token', [AccessTokenController::class, 'issueToken'])
            ->name('passport.token');


        Route::post('/device/code', [DeviceCodeController::class, '__invoke'])
            ->name('device.code');
    });

    Route::group([
        'prefix' => 'public',
        'as' => 'public.',
        'middleware' => ['throttle:system:general:api']
    ], function () {
        Route::resource('/countries', CountriesController::class)->only('index');
        Route::get('language/{locale?}', [LocaleController::class, 'locale'])->name('locale');
    });
});
