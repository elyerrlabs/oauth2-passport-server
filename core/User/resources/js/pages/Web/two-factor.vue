<!--
OAuth2 Passport Server — a centralized, modular authorization server
implementing OAuth 2.0 and OpenID Connect specifications.

Copyright (c) 2026 Elvis Yerel Roman Concha

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program. If not, see <https://www.gnu.org/licenses/>.

Author: Elvis Yerel Roman Concha
Contact: yerel9212@yahoo.es

SPDX-License-Identifier: AGPL-3.0-or-later
-->

<template>
    <v-main-layout>
        <div class="mx-auto max-w-5xl space-y-6 px-4 py-4 sm:px-6">
            <div
                class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800"
            >
                <div
                    class="bg-gradient-to-r from-blue-600 via-sky-600 to-cyan-600 px-6 py-8 text-white"
                >
                    <div
                        class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between"
                    >
                        <div class="max-w-2xl">
                            <div
                                class="mb-3 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-white/15 backdrop-blur-sm"
                            >
                                <i
                                    class="mdi mdi-shield-key-outline text-2xl"
                                ></i>
                            </div>
                            <h1 class="text-2xl font-bold sm:text-3xl">
                                {{ __("Two-Factor Authentication") }}
                            </h1>
                            <p class="mt-2 text-sm text-blue-50 sm:text-base">
                                {{
                                    __(
                                        "Protect your account with an extra verification step when signing in.",
                                    )
                                }}
                            </p>
                        </div>

                        <div
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:min-w-[320px]"
                        >
                            <div
                                class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm"
                            >
                                <div
                                    class="text-xs uppercase tracking-[0.2em] text-blue-100"
                                >
                                    {{ __("Status") }}
                                </div>
                                <div
                                    class="mt-2 flex items-center gap-2 text-sm font-medium"
                                >
                                    <span
                                        class="h-2.5 w-2.5 rounded-full"
                                        :class="
                                            isTwoFactorEnabled
                                                ? 'bg-emerald-300'
                                                : 'bg-amber-300'
                                        "
                                    ></span>
                                    {{
                                        isTwoFactorEnabled
                                            ? __("Protected")
                                            : __("Not enabled")
                                    }}
                                </div>
                            </div>

                            <div
                                class="rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm"
                            >
                                <div
                                    class="text-xs uppercase tracking-[0.2em] text-blue-100"
                                >
                                    {{ __("Recovery Codes") }}
                                </div>
                                <div class="mt-2 text-sm font-medium">
                                    {{ recoveryCodes.length || 0 }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="p-6 sm:p-8">
                    <div
                        v-if="message"
                        class="mb-6 flex items-start gap-3 rounded-2xl border p-4 text-sm"
                        :class="messageClasses"
                    >
                        <i :class="messageIcon" class="mt-0.5 text-lg"></i>
                        <p>{{ message }}</p>
                    </div>

                    <div
                        class="grid gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(280px,1fr)]"
                    >
                        <div
                            class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 dark:border-slate-700 dark:bg-slate-900/30"
                        >
                            <!-- 2FA NOT ENABLED -->
                            <div
                                v-if="!isTwoFactorEnabled && !isSetupInProgress"
                            >
                                <h3
                                    class="mb-2 text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ __("Enable Two-Factor Authentication") }}
                                </h3>

                                <p
                                    class="mb-6 text-gray-600 dark:text-gray-400"
                                >
                                    {{
                                        __(
                                            "Protect your account by requiring a one-time code at login.",
                                        )
                                    }}
                                </p>

                                <v-button
                                    @click="startTwoFactorSetup"
                                    :disabled="loading"
                                    :loading="loading"
                                    :label="__('Start 2FA Setup')"
                                    left-icon="mdi mdi-shield-plus-outline"
                                    variant="primary"
                                    full-width
                                >
                                </v-button>
                            </div>

                            <!-- SETUP IN PROGRESS -->
                            <div v-else-if="isSetupInProgress">
                                <div class="mb-6">
                                    <h3
                                        class="mb-2 text-lg font-semibold text-gray-900 dark:text-white"
                                    >
                                        {{ __("Scan QR Code") }}
                                    </h3>
                                    <p
                                        class="text-sm text-gray-600 dark:text-gray-400"
                                    >
                                        {{
                                            __(
                                                "Use Google Authenticator, 1Password, Authy or another compatible app.",
                                            )
                                        }}
                                    </p>
                                </div>

                                <div
                                    class="grid gap-6 xl:grid-cols-[280px_minmax(0,1fr)]"
                                >
                                    <div
                                        class="rounded-2xl border border-slate-200 bg-white p-5 text-center dark:border-slate-700 dark:bg-slate-800"
                                    >
                                        <div
                                            v-if="qrCodeSvg"
                                            class="inline-flex rounded-2xl bg-white p-4 shadow-sm"
                                            v-html="qrCodeSvg"
                                        />
                                    </div>

                                    <div class="space-y-5">
                                        <div
                                            class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800"
                                        >
                                            <p
                                                class="mb-2 text-sm text-gray-600 dark:text-gray-400"
                                            >
                                                {{ __("Manual setup key") }}
                                            </p>
                                            <code
                                                class="block break-all rounded-xl bg-slate-100 px-4 py-3 font-mono text-base text-blue-600 dark:bg-slate-900 dark:text-blue-400"
                                            >
                                                {{ secretKey }}
                                            </code>
                                        </div>

                                        <v-input
                                            v-model="verificationCode"
                                            :label="__('Verification code')"
                                            :placeholder="__('000000')"
                                            maxlength="6"
                                            inputmode="numeric"
                                            autocomplete="one-time-code"
                                            :input-class="[
                                                'text-center text-2xl tracking-[0.35em]',
                                                verificationCode.length === 6
                                                    ? 'border-green-500 dark:border-green-400'
                                                    : '',
                                            ]"
                                            @input="formatVerificationCode"
                                        />

                                        <div
                                            class="flex flex-col gap-3 sm:flex-row"
                                        >
                                            <v-button
                                                @click="confirmTwoFactorSetup"
                                                :disabled="
                                                    verificationCode.length !==
                                                        6 || loading
                                                "
                                                :loading="loading"
                                                :label="__('Confirm & Enable')"
                                                left-icon="mdi mdi-check-decagram-outline"
                                                variant="success"
                                                full-width
                                            >
                                            </v-button>
                                            <v-button
                                                @click="cancelSetup"
                                                :disabled="loading"
                                                :label="__('Cancel')"
                                                variant="light"
                                                full-width
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 2FA ENABLED -->
                            <div v-else>
                                <div class="flex items-center gap-3 mb-4">
                                    <div
                                        class="w-10 h-10 rounded-full flex items-center justify-center bg-green-500/20"
                                    >
                                        <svg
                                            class="w-6 h-6 text-green-500 dark:text-green-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M5 13l4 4L19 7"
                                            />
                                        </svg>
                                    </div>

                                    <div>
                                        <h3
                                            class="text-lg font-semibold text-gray-900 dark:text-white"
                                        >
                                            {{
                                                __(
                                                    "Two-Factor Authentication Enabled",
                                                )
                                            }}
                                        </h3>
                                        <p
                                            class="text-sm text-gray-600 dark:text-gray-400"
                                        >
                                            {{
                                                __("Your account is protected.")
                                            }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex gap-3 flex-wrap">
                                    <v-button
                                        @click="loadRecoveryCodes"
                                        :label="__('View Recovery Codes')"
                                        left-icon="mdi mdi-key-chain-variant"
                                        variant="light"
                                        class="flex-1"
                                    >
                                    </v-button>

                                    <v-button
                                        @click="isDisableChallenge = true"
                                        :label="__('Disable 2FA')"
                                        left-icon="mdi mdi-shield-off-outline"
                                        variant="danger"
                                        class="flex-1"
                                    >
                                    </v-button>

                                    <v-button
                                        v-if="recoveryCodes.length"
                                        @click="regenerateRecoveryCodes"
                                        :loading="loading"
                                        :label="__('Regenerate Recovery Codes')"
                                        left-icon="mdi mdi-refresh"
                                        variant="warning"
                                        class="flex-1"
                                    >
                                    </v-button>
                                </div>

                                <div
                                    v-if="isDisableChallenge"
                                    class="mt-6 p-4 rounded-xl border border-red-300 bg-red-50 dark:border-red-800 dark:bg-red-900/20"
                                >
                                    <h4
                                        class="font-semibold mb-2 text-red-700 dark:text-red-400"
                                    >
                                        {{
                                            __(
                                                "Confirm Disable Two-Factor Authentication",
                                            )
                                        }}
                                    </h4>

                                    <p
                                        class="text-sm mb-4 text-red-600 dark:text-red-300"
                                    >
                                        {{
                                            __(
                                                "Enter the 6-digit code from your authenticator app to continue.",
                                            )
                                        }}
                                    </p>

                                    <v-input
                                        v-model="disableCode"
                                        :label="__('Authentication code')"
                                        :placeholder="__('000000')"
                                        maxlength="6"
                                        inputmode="numeric"
                                        autocomplete="one-time-code"
                                        :input-class="[
                                            'mb-4 text-center text-2xl tracking-[0.35em] border-red-300 dark:border-red-700',
                                            disableCode.length === 6
                                                ? 'border-green-500 dark:border-green-400'
                                                : '',
                                        ]"
                                        @input="formatDisableCode"
                                    />

                                    <div class="flex gap-3">
                                        <v-button
                                            @click="confirmDisableTwoFactor"
                                            :disabled="
                                                disableCode.length !== 6 ||
                                                loading
                                            "
                                            :loading="loading"
                                            :label="__('Confirm Disable')"
                                            left-icon="mdi mdi-alert-octagon-outline"
                                            variant="danger"
                                            full-width
                                        >
                                        </v-button>

                                        <v-button
                                            @click="isDisableChallenge = false"
                                            :disabled="loading"
                                            :label="__('Cancel')"
                                            variant="light"
                                            full-width
                                        >
                                        </v-button>
                                    </div>
                                </div>

                                <!-- Recovery Codes -->
                                <div v-if="recoveryCodes.length" class="mt-6">
                                    <h4
                                        class="font-semibold mb-2 text-gray-900 dark:text-white"
                                    >
                                        {{ __("Recovery Codes") }}
                                    </h4>

                                    <p
                                        class="mb-3 text-sm text-gray-600 dark:text-gray-400"
                                    >
                                        {{
                                            __(
                                                "Store these codes somewhere safe. Each code can be used once if you lose access to your authenticator app.",
                                            )
                                        }}
                                    </p>

                                    <div class="grid grid-cols-2 gap-2">
                                        <code
                                            v-for="(code, i) in recoveryCodes"
                                            :key="i"
                                            class="p-2 rounded text-center font-mono bg-gray-100 text-blue-600 dark:bg-gray-900 dark:text-blue-400"
                                        >
                                            {{ code }}
                                        </code>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <aside class="space-y-4">
                            <div
                                class="rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800"
                            >
                                <h2
                                    class="mb-3 text-base font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ __("How it works") }}
                                </h2>
                                <ul
                                    class="space-y-3 text-sm text-gray-600 dark:text-gray-400"
                                >
                                    <li class="flex gap-3">
                                        <span
                                            class="mt-0.5 h-2 w-2 rounded-full bg-blue-500"
                                        ></span>
                                        <span>{{
                                            __(
                                                "Scan the QR code with an authenticator app.",
                                            )
                                        }}</span>
                                    </li>
                                    <li class="flex gap-3">
                                        <span
                                            class="mt-0.5 h-2 w-2 rounded-full bg-blue-500"
                                        ></span>
                                        <span>{{
                                            __(
                                                "Enter the 6-digit code generated by the app.",
                                            )
                                        }}</span>
                                    </li>
                                    <li class="flex gap-3">
                                        <span
                                            class="mt-0.5 h-2 w-2 rounded-full bg-blue-500"
                                        ></span>
                                        <span>{{
                                            __(
                                                "Save your recovery codes in a safe place.",
                                            )
                                        }}</span>
                                    </li>
                                </ul>
                            </div>

                            <div
                                class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 dark:border-emerald-800 dark:bg-emerald-900/20"
                            >
                                <div class="mb-3 flex items-center gap-3">
                                    <div
                                        class="flex h-10 w-10 items-center justify-center rounded-2xl bg-emerald-500/15"
                                    >
                                        <i
                                            class="mdi mdi-lock-check-outline text-xl text-emerald-600 dark:text-emerald-400"
                                        ></i>
                                    </div>
                                    <h2
                                        class="text-base font-semibold text-emerald-800 dark:text-emerald-300"
                                    >
                                        {{ __("Security Tips") }}
                                    </h2>
                                </div>

                                <ul
                                    class="space-y-3 text-sm text-emerald-700 dark:text-emerald-300"
                                >
                                    <li>
                                        {{
                                            __(
                                                "Do not share your recovery codes.",
                                            )
                                        }}
                                    </li>
                                    <li>
                                        {{
                                            __(
                                                "Use a trusted authenticator app on a device you control.",
                                            )
                                        }}
                                    </li>
                                    <li>
                                        {{
                                            __(
                                                "Regenerate recovery codes if you think they were exposed.",
                                            )
                                        }}
                                    </li>
                                </ul>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>

            <section
                v-if="passkeysEnabled"
                class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800"
            >
                <div
                    class="border-b border-slate-200 px-6 py-5 dark:border-slate-700 sm:px-8"
                >
                    <div class="flex items-start gap-3">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-violet-100 text-violet-700 dark:bg-violet-900/30 dark:text-violet-300"
                        >
                            <i class="mdi mdi-fingerprint text-2xl"></i>
                        </span>
                        <div>
                            <h2
                                class="text-lg font-semibold text-gray-900 dark:text-white"
                            >
                                {{ __("Passkeys") }}
                            </h2>
                            <p
                                class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                            >
                                {{
                                    __(
                                        "Sign in securely with your device or a password manager.",
                                    )
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-5 p-6 sm:p-8">
                    <!-- Changing this preference requires explicit confirmation before saving. -->
                    <div
                        class="flex flex-col gap-4 rounded-xl border border-slate-200 p-4 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div>
                            <h3
                                class="font-medium text-gray-900 dark:text-white"
                            >
                                {{ __("Require passkey sign-in") }}
                            </h3>
                            <p
                                class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                            >
                                {{
                                    passkeys.length
                                        ? __(
                                              "Disable password-only sign-in for this account. You can sign in with a registered passkey.",
                                          )
                                        : __(
                                              "Add a passkey before enabling this option.",
                                          )
                                }}
                            </p>
                        </div>
                        <label class="inline-flex items-center gap-3">
                            <span
                                class="text-sm text-gray-700 dark:text-gray-300"
                                >{{
                                    passkeyOnlyLogin ? __("On") : __("Off")
                                }}</span
                            >
                            <input
                                :checked="passkeyOnlyLogin"
                                type="checkbox"
                                class="h-5 w-5 rounded border-slate-300 text-violet-600 focus:ring-violet-500"
                                :disabled="
                                    passkeyPreferenceLoading ||
                                    (!passkeyOnlyLogin && !passkeys.length)
                                "
                                @change="updatePasskeyOnlyLogin"
                            />
                        </label>
                    </div>

                    <div
                        v-if="passkeyMessage"
                        class="rounded-xl border px-4 py-3 text-sm"
                        :class="
                            passkeyMessageType === 'error'
                                ? 'border-red-200 bg-red-50 text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300'
                                : 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300'
                        "
                        role="status"
                    >
                        {{ passkeyMessage }}
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <v-input
                            v-model="newPasskeyName"
                            :label="__('Passkey name')"
                            :placeholder="__('For example, My laptop')"
                            class="flex-1"
                        />
                        <v-button
                            @click="registerPasskey"
                            :disabled="passkeyLoading || !newPasskeyName.trim()"
                            :loading="passkeyLoading"
                            :label="__('Add passkey')"
                            left-icon="mdi mdi-plus"
                            variant="primary"
                        />
                    </div>

                    <div
                        v-if="!passkeys.length"
                        class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-gray-500 dark:border-slate-600 dark:text-gray-400"
                    >
                        {{ __("No passkeys registered.") }}
                    </div>

                    <ul
                        v-else
                        class="divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-700 dark:border-slate-700"
                    >
                        <li
                            v-for="passkey in passkeys"
                            :key="passkey.id"
                            class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="flex items-start gap-3">
                                <i
                                    class="mdi mdi-key-chain-variant mt-0.5 text-xl text-violet-600 dark:text-violet-400"
                                ></i>
                                <div>
                                    <p
                                        class="font-medium text-gray-900 dark:text-white"
                                    >
                                        {{ passkey.name }}
                                    </p>
                                    <p
                                        class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{ __("Passkey added") }}
                                        {{
                                            formatPasskeyDate(
                                                passkey.created_at,
                                            )
                                        }}
                                        <span v-if="passkey.last_used_at">
                                            · {{ __("Last used") }}
                                            {{
                                                formatPasskeyDate(
                                                    passkey.last_used_at,
                                                )
                                            }}</span
                                        >
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="self-start rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20 sm:self-auto"
                                @click="deletePasskey(passkey)"
                            >
                                <i class="mdi mdi-delete-outline mr-1"></i
                                >{{ __("Remove") }}
                            </button>
                        </li>
                    </ul>
                </div>
            </section>

            <!-- Connected Devices -->
            <section
                class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800"
            >
                <div
                    class="border-b border-slate-200 px-6 py-5 dark:border-slate-700 sm:px-8"
                >
                    <div class="flex items-start gap-3">
                        <span
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300"
                        >
                            <i class="mdi mdi-devices text-2xl"></i>
                        </span>

                        <div>
                            <h2
                                class="text-lg font-semibold text-gray-900 dark:text-white"
                            >
                                {{ __("Connected Devices") }}
                            </h2>
                            <p
                                class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                            >
                                {{
                                    __(
                                        "Manage devices and browser sessions connected to your account.",
                                    )
                                }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 p-6 sm:p-8">
                    <div class="flex items-center justify-between">
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ __("Active sessions") }}
                        </p>

                        <span
                            class="rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/30 dark:text-blue-300"
                        >
                            {{ devices.length }}
                        </span>
                    </div>

                    <div
                        v-if="!devices.length"
                        class="rounded-xl border border-dashed border-slate-300 px-4 py-8 text-center text-sm text-gray-500 dark:border-slate-600 dark:text-gray-400"
                    >
                        <i class="mdi mdi-devices-off mb-2 block text-3xl"></i>
                        {{ __("No connected devices found.") }}
                    </div>

                    <ul
                        v-else
                        class="divide-y divide-slate-200 rounded-xl border border-slate-200 dark:divide-slate-700 dark:border-slate-700"
                    >
                        <li
                            v-for="device in devices"
                            :key="device.id"
                            class="flex flex-col gap-4 p-4 sm:flex-row sm:items-start sm:justify-between"
                        >
                            <div class="flex min-w-0 items-start gap-3">
                                <span
                                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300"
                                >
                                    <i
                                        :class="deviceIcon(device.agent)"
                                        class="text-2xl"
                                    ></i>
                                </span>

                                <div class="min-w-0 flex-1">
                                    <div
                                        class="flex flex-wrap items-center gap-2"
                                    >
                                        <p
                                            class="font-medium text-gray-900 dark:text-white"
                                        >
                                            {{ getDeviceName(device.agent) }}
                                        </p>

                                        <span
                                            v-if="device.current"
                                            class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-300"
                                        >
                                            {{ __("This device") }}
                                        </span>
                                    </div>

                                    <p
                                        class="mt-1 break-all text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{ device.agent }}
                                    </p>

                                    <div
                                        class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        <span
                                            class="inline-flex items-center gap-1"
                                        >
                                            <i
                                                class="mdi mdi-ip-network-outline"
                                            ></i>
                                            {{ device.ip }}
                                        </span>

                                        <span
                                            class="inline-flex items-center gap-1"
                                        >
                                            <i
                                                class="mdi mdi-clock-outline"
                                            ></i>
                                            {{ __("Last active") }}:
                                            {{ device.last_activity }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <v-session-delete
                                v-if="!device.current"
                                :item="device"
                                @deleted="deleteSession"
                            />
                            <span
                                v-if="device.current"
                                class="shrink-0 text-xs font-medium text-emerald-600 dark:text-emerald-400 sm:text-right"
                            >
                                <i
                                    class="mdi mdi-check-circle-outline mr-1"
                                ></i>
                                {{ __("Currently active") }}
                            </span>
                        </li>
                    </ul>

                    <p
                        class="text-xs leading-relaxed text-gray-500 dark:text-gray-400"
                    >
                        {{
                            __(
                                "If you notice a device or session you do not recognize, consider signing out of that device and changing your password.",
                            )
                        }}
                    </p>
                </div>
            </section>

            <!-- Confirm both enabling and disabling password login before persisting the choice. -->
            <v-modal
                v-model="passkeyConfirmationOpen"
                :title="__('Confirm passkey sign-in change')"
            >
                <template #body>
                    <div class="space-y-5">
                        <div
                            class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 dark:border-amber-800 dark:bg-amber-900/20 dark:text-amber-300"
                        >
                            <i class="mdi mdi-alert-outline mt-0.5 text-xl"></i>
                            <p class="text-sm">
                                {{
                                    pendingPasskeyOnlyLogin
                                        ? __(
                                              "Password sign-in will be disabled for this account. Make sure you can access your registered passkey before continuing.",
                                          )
                                        : __(
                                              "Password sign-in will be enabled again for this account. Continue only if you want to allow password login.",
                                          )
                                }}
                            </p>
                        </div>
                        <div class="flex justify-end gap-3">
                            <v-button
                                @click="cancelPasskeyOnlyLogin"
                                :label="__('Cancel')"
                                variant="secondary"
                                :disabled="passkeyPreferenceLoading"
                            />
                            <v-button
                                @click="confirmPasskeyOnlyLogin"
                                :label="
                                    pendingPasskeyOnlyLogin
                                        ? __('Disable password sign-in')
                                        : __('Enable password sign-in')
                                "
                                :variant="
                                    pendingPasskeyOnlyLogin
                                        ? 'warning'
                                        : 'primary'
                                "
                                :loading="passkeyPreferenceLoading"
                            />
                        </div>
                    </div>
                </template>
            </v-modal>
        </div>
    </v-main-layout>
</template>

<script setup>
import { ref, computed, onMounted } from "vue";
import { usePage } from "@inertiajs/vue3";
import VMainLayout from "@/components/VMainLayout.vue";
import VButton from "@/components/VButton.vue";
import VInput from "@/components/VInput.vue";
import VModal from "@/components/VModal.vue";
import { Passkeys } from "@laravel/passkeys";
import VSessionDelete from "./DeleteSession.vue";

const page = usePage();
const user = ref({});
const passkeysEnabled = Boolean(page.props.passkeysEnabled);
const passkeys = ref(page.props.passkeys ?? []);
const passkeyOnlyLogin = ref(Boolean(page.props.passkeyOnlyLogin));
const passkeyPreferenceLoading = ref(false);
const passkeyConfirmationOpen = ref(false);
const pendingPasskeyOnlyLogin = ref(false);
const passkeyLoading = ref(false);
const newPasskeyName = ref("");
const passkeyMessage = ref("");
const passkeyMessageType = ref("success");
const devices = ref(page.props.devices?.data ?? []);

// UI state
const loading = ref(false);

const isDisableChallenge = ref(false);
const disableCode = ref("");

// Derived state (SOURCE OF TRUTH)
const isTwoFactorEnabled = computed(() =>
    Boolean(user.value?.two_factor_enabled),
);

// Setup flow
const isSetupInProgress = ref(false);
const qrCodeSvg = ref("");
const secretKey = ref("");
const verificationCode = ref("");

// Recovery
const recoveryCodes = ref([]);

// Messages
const message = ref("");
const messageType = ref("info");

// --------------------------------
// Lifecycle
// --------------------------------
onMounted(() => {
    user.value = page.props.user;

    if (user.value.two_factor_enabled) {
        loadRecoveryCodes();
    }
});

const formatPasskeyDate = (date) => {
    if (!date) return "";
    return new Intl.DateTimeFormat(undefined, { dateStyle: "medium" }).format(
        new Date(date),
    );
};

const registerPasskey = async () => {
    const name = newPasskeyName.value.trim();
    if (!name || passkeyLoading.value) return;

    if (!Passkeys.isSupported()) {
        passkeyMessage.value = __(
            "Passkeys are not supported by this browser.",
        );
        passkeyMessageType.value = "error";
        return;
    }

    passkeyLoading.value = true;
    passkeyMessage.value = "";
    try {
        const response = await Passkeys.register({
            name,
            routes: {
                options: page.props.passkeyRoutes.registrationOptions,
                submit: page.props.passkeyRoutes.store,
            },
        });

        passkeys.value.unshift({
            // Passkeys.register returns the decoded JSON response directly;
            // Laravel responds with { id, name, status }, not { data: {...} }.
            id: response?.id,
            name: response?.name || name,
            created_at: new Date().toISOString(),
            last_used_at: null,
        });
        newPasskeyName.value = "";
        passkeyMessage.value = __("Passkey registered successfully.");
        passkeyMessageType.value = "success";
    } catch (error) {
        passkeyMessage.value =
            error.response?.data?.message ||
            error.message ||
            __("Passkey registration failed.");
        passkeyMessageType.value = "error";
    } finally {
        passkeyLoading.value = false;
    }
};

const getDeviceName = (agent = "") => {
    if (/Firefox/i.test(agent)) return "Firefox";
    if (/Edg/i.test(agent)) return "Microsoft Edge";
    if (/Chrome/i.test(agent)) return "Google Chrome";
    if (/Safari/i.test(agent)) return "Safari";
    if (/Opera|OPR/i.test(agent)) return "Opera";

    return __("Unknown browser");
};

const deviceIcon = (agent = "") => {
    if (/Mobile|Android|iPhone|iPad/i.test(agent)) {
        return "mdi mdi-cellphone";
    }

    if (/Windows|Macintosh|Linux|X11/i.test(agent)) {
        return "mdi mdi-laptop";
    }

    return "mdi mdi-devices";
};

const deleteSession = (item) => {
    devices.value = devices.value.filter((device) => device.id !== item.id);
};

const deletePasskey = async (passkey) => {
    if (
        passkeyLoading.value ||
        !window.confirm(__("Are you sure you want to remove this passkey?"))
    )
        return;

    passkeyLoading.value = true;
    passkeyMessage.value = "";
    try {
        const url = page.props.passkeyRoutes.destroy.replace(
            "__passkey__",
            passkey.id,
        );
        await window.$server.delete(url);
        passkeys.value = passkeys.value.filter(
            (item) => item.id !== passkey.id,
        );
        if (!passkeys.value.length && passkeyOnlyLogin.value) {
            passkeyOnlyLogin.value = false;
        }
        passkeyMessage.value = __("Passkey removed.");
        passkeyMessageType.value = "success";
    } catch (error) {
        passkeyMessage.value =
            error.response?.data?.message ||
            __("Unable to remove this passkey.");
        passkeyMessageType.value = "error";
    } finally {
        passkeyLoading.value = false;
    }
};

const updatePasskeyOnlyLoginValue = async (enabled) => {
    passkeyPreferenceLoading.value = true;
    try {
        const response = await window.$server.put(
            "/auth/user/passkey-only-login",
            { enabled },
        );
        passkeyOnlyLogin.value = Boolean(response.data.enabled);
    } catch (error) {
        passkeyOnlyLogin.value = !enabled;
        passkeyMessage.value =
            error.response?.data?.message ||
            __("Unable to update passkey sign-in preference.");
        passkeyMessageType.value = "error";
        throw error;
    } finally {
        passkeyPreferenceLoading.value = false;
    }
};

const updatePasskeyOnlyLogin = async () => {
    // Keep the checkbox on its persisted value while the requested change awaits confirmation.
    // Restore the controlled checkbox immediately; the modal action will commit it.
    const checkbox = document.activeElement;
    if (checkbox instanceof HTMLInputElement && checkbox.type === "checkbox") {
        checkbox.checked = passkeyOnlyLogin.value;
    }
    pendingPasskeyOnlyLogin.value = !passkeyOnlyLogin.value;
    passkeyConfirmationOpen.value = true;
};

const cancelPasskeyOnlyLogin = () => {
    passkeyConfirmationOpen.value = false;
    pendingPasskeyOnlyLogin.value = passkeyOnlyLogin.value;
};

const confirmPasskeyOnlyLogin = async () => {
    try {
        await updatePasskeyOnlyLoginValue(pendingPasskeyOnlyLogin.value);
        passkeyConfirmationOpen.value = false;
    } catch {
        // Keep the dialog open so the user can retry or cancel.
    }
};

// --------------------------------
// Helpers
// --------------------------------
const formatVerificationCode = (value) => {
    verificationCode.value = String(value).replace(/\D/g, "").slice(0, 6);
};

const formatDisableCode = (value) => {
    disableCode.value = String(value).replace(/\D/g, "").slice(0, 6);
};

const cancelSetup = () => {
    isSetupInProgress.value = false;
    qrCodeSvg.value = "";
    secretKey.value = "";
    verificationCode.value = "";
    message.value = "";
};

const messageClasses = computed(() => {
    if (messageType.value === "success") {
        return "border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300";
    }

    if (messageType.value === "error") {
        return "border-red-200 bg-red-50 text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300";
    }

    return "border-blue-200 bg-blue-50 text-blue-700 dark:border-blue-800 dark:bg-blue-900/20 dark:text-blue-300";
});

const messageIcon = computed(() => {
    if (messageType.value === "success") {
        return "mdi mdi-check-circle-outline";
    }

    if (messageType.value === "error") {
        return "mdi mdi-alert-circle-outline";
    }

    return "mdi mdi-information-outline";
});

// --------------------------------
// 2FA Actions
// --------------------------------
const startTwoFactorSetup = async () => {
    loading.value = true;
    try {
        await $server.post("/auth/user/two-factor-authentication");

        const qr = await $server.get("/auth/user/two-factor-qr-code");
        const secret = await $server.get("/auth/user/two-factor-secret-key");

        qrCodeSvg.value = qr.data.svg ?? qr.data;
        secretKey.value = secret.data.secretKey ?? secret.data;

        isSetupInProgress.value = true;
        message.value = __("Scan the QR code with your authenticator app");
        messageType.value = __("info");
    } catch {
        message.value = __("Failed to start 2FA setup");
        messageType.value = "error";
    } finally {
        loading.value = false;
    }
};

const confirmTwoFactorSetup = async () => {
    if (verificationCode.value.length !== 6) return;

    loading.value = true;
    try {
        await $server.post("/auth/user/confirmed-two-factor-authentication", {
            code: verificationCode.value,
        });

        user.value.two_factor_enabled = true;
        isSetupInProgress.value = false;

        await loadRecoveryCodes();

        message.value = __("Two-factor authentication enabled");
        messageType.value = "success";
    } catch {
        message.value = __("Invalid verification code");
        messageType.value = "error";
    } finally {
        loading.value = false;
    }
};

const confirmDisableTwoFactor = async () => {
    if (disableCode.value.length !== 6) return;

    loading.value = true;
    try {
        await $server.delete("/auth/user/two-factor-authentication", {
            data: {
                code: disableCode.value,
            },
        });

        user.value.two_factor_enabled = false;
        isDisableChallenge.value = false;
        disableCode.value = "";
        recoveryCodes.value = [];

        message.value = __("Two-factor authentication disabled");
        messageType.value = "success";
    } catch {
        message.value = __("Invalid authentication code");
        messageType.value = "error";
    } finally {
        loading.value = false;
    }
};

// --------------------------------
// Recovery
// --------------------------------
const loadRecoveryCodes = async () => {
    const res = await $server.get("/auth/user/two-factor-recovery-codes");
    recoveryCodes.value = Array.isArray(res.data)
        ? res.data
        : (res.data.recovery_codes ?? []);
};

const regenerateRecoveryCodes = async () => {
    if (
        !confirm(
            __("Regenerate recovery codes? Your old codes will stop working."),
        )
    ) {
        return;
    }

    loading.value = true;
    try {
        await $server.post("/auth/user/two-factor-recovery-codes");

        await loadRecoveryCodes();

        message.value = __("Recovery codes regenerated successfully");
        messageType.value = "success";
    } catch {
        message.value = __("Failed to regenerate recovery codes");
        messageType.value = "error";
    } finally {
        loading.value = false;
    }
};
</script>
