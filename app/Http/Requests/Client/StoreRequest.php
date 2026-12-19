<?php

namespace App\Http\Requests\Client;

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

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|max:191',
            'redirect' => [
                'required_without_all:enableDeviceFlow,enableClientCredentials',
                function ($attribute, $value, $fail) {
                    $urls = explode(',', $value);

                    if (!(bool) $this->input('enableDeviceFlow', false)
                        && !(bool) $this->input('enableClientCredentials', false)) {
                        foreach ($urls as $url) {
                            $url = trim($url);
                            if (!preg_match('/^(https?:\/\/)/i', $url)) {
                                $fail(__(
                                    'Each URL in :attribute must start with http or https. invalid url :value',
                                    ['attribute' => $attribute, 'value' => $url]
                                ));
                                break;
                            }
                        }
                    }
                }
            ],
            'confidential' => 'boolean',
            'enableDeviceFlow' => 'boolean',
            'enableClientCredentials' => 'boolean',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->boolean('enableClientCredentials') && $this->boolean('enableDeviceFlow')) {
                $validator->errors()->add(
                    'enableClientCredentials',
                    __('Client Credentials Flow cannot be combined with Device Authorization Flow.')
                );
            }

            if ($this->boolean('enableClientCredentials') && !$this->boolean('confidential')) {
                $validator->errors()->add(
                    'confidential',
                    __('Client Credentials Flow requires a confidential client.')
                );
            }
        }];
    }
}
