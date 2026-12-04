@extends('layouts.pages')

@push('head')
    @include('layouts.parts.title', ['title' => __('Device Authorization')])
@endpush

@section('content')
    <div class="min-h-screen bg-gray-50 dark:bg-gray-900 flex items-center justify-center px-4 py-8 transition-colors duration-200">
        <div class="w-full max-w-md">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg dark:shadow-gray-900/50 overflow-hidden transition-colors duration-200">

                <!-- Header -->
                <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/50">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center space-x-3">
                            <div class="w-8 h-8 bg-linear-to-br from-blue-500 to-indigo-600 rounded-lg flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10 2a8 8 0 100 16 8 8 0 000-16zm0 14a6 6 0 110-12 6 6 0 010 12z" />
                                    <path d="M10 4a1 1 0 011 1v5a1 1 0 01-1 1H6a1 1 0 110-2h3V5a1 1 0 011-1z" />
                                </svg>
                            </div>

                            <div>
                                <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                                    {{ config('app.name') }}
                                </h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('Device Authorization') }}
                                </p>
                            </div>
                        </div>

                        <x-theme />
                    </div>
                </div>

                <!-- Content -->
                <div class="p-6 space-y-6">

                    <div class="text-center space-y-2">
                        <div class="mx-auto w-14 h-14 rounded-2xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                            <svg class="w-7 h-7 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>

                        <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('Enter your device code') }}
                        </h1>

                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            {{ __('Enter the code displayed on your device to continue with authorization.') }}
                        </p>
                    </div>

                    <!-- Code Form -->
                    <form method="GET" action="{{ route('passport.device.authorizations.authorize') }}" class="space-y-4">
                        <div>
                            <label for="user_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                {{ __('Device code') }}
                            </label>

                            <input
                                id="user_code"
                                name="user_code"
                                type="text"
                                value="{{ old('user_code') }}"
                                placeholder="{{ __('Enter your code') }}"
                                autocomplete="off"
                                autocapitalize="characters"
                                spellcheck="false"
                                required
                                autofocus
                                class="w-full px-4 py-3 text-center text-lg font-mono tracking-widest uppercase text-gray-900 dark:text-gray-100 bg-gray-50 dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 placeholder:text-gray-400 dark:placeholder:text-gray-500 transition-colors duration-200"
                            >

                            @error('user_code')
                                <p class="mt-2 text-sm text-red-600 dark:text-red-400">
                                    {{ $message }}
                                </p>
                            @enderror

                            @if ($errors->has('user_code') === false && $errors->any())
                                <div class="mt-2 text-sm text-red-600 dark:text-red-400">
                                    {{ $errors->first() }}
                                </div>
                            @endif
                        </div>

                        <button
                            type="submit"
                            class="w-full px-4 py-3 bg-linear-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white font-medium rounded-lg transition-colors duration-200 shadow-sm hover:shadow-md cursor-pointer text-sm"
                        >
                            <span class="flex items-center justify-center">
                                {{ __('Continue') }}

                                <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </button>
                    </form>

                    <!-- Information -->
                    <div class="flex items-start space-x-3 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-100 dark:border-blue-800/30">
                        <svg class="w-5 h-5 text-blue-500 dark:text-blue-400 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                clip-rule="evenodd" />
                        </svg>

                        <div class="text-xs text-gray-600 dark:text-gray-400">
                            <span class="font-medium text-blue-700 dark:text-blue-400">
                                {{ __('Security notice') }}
                            </span>

                            <p class="mt-0.5">
                                {{ __('Only enter a code displayed by a device you trust. Never share your device code with another person.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-6 py-3 bg-gray-50/80 dark:bg-gray-800/50 border-t border-gray-200 dark:border-gray-700">
                    <p class="text-center text-xs text-gray-400 dark:text-gray-500">
                        {{ __('Powered by') }}
                        <span class="font-medium text-gray-600 dark:text-gray-400">
                            {{ config('app.org_name', config('app.name')) }}
                        </span>
                        <span class="mx-1">·</span>
                        {{ __('Secure & Private') }}
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection