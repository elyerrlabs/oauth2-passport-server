@extends('layouts.pages')

@section('content')
    <main class="min-h-screen bg-linear-to-br from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800 flex items-center justify-center p-6">
        <section class="w-full max-w-lg text-center">
            <p class="text-sm font-semibold uppercase tracking-widest text-amber-600 dark:text-amber-400">{{ __('Request expired') }}</p>
            <h1 class="mt-4 text-8xl font-bold text-gray-900 dark:text-white">419</h1>
            <p class="mt-5 text-lg text-gray-600 dark:text-gray-300">
                {{ __('Your session has expired. Refresh the page and try again.') }}
            </p>
            <a href="{{ url()->current() }}" class="mt-8 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-700">
                <i class="mdi mdi-refresh" aria-hidden="true"></i>
                {{ __('Refresh page') }}
            </a>
        </section>
    </main>
@endsection
