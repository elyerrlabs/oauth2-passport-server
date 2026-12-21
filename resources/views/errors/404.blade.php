@extends('layouts.pages')

@section('content')
    <main class="min-h-screen bg-linear-to-br from-gray-50 to-gray-100 dark:from-gray-900 dark:to-gray-800 flex items-center justify-center p-6">
        <section class="w-full max-w-lg text-center">
            <p class="text-sm font-semibold uppercase tracking-widest text-blue-600 dark:text-blue-400">{{ __('Page not found') }}</p>
            <h1 class="mt-4 text-8xl font-bold text-gray-900 dark:text-white">404</h1>
            <p class="mt-5 text-lg text-gray-600 dark:text-gray-300">
                {{ __('The page you are looking for could not be found.') }}
            </p>
            <a href="{{ url('/') }}" class="mt-8 inline-flex items-center gap-2 rounded-lg bg-blue-600 px-5 py-3 font-semibold text-white transition hover:bg-blue-700">
                <i class="mdi mdi-arrow-left" aria-hidden="true"></i>
                {{ __('Go to home page') }}
            </a>
        </section>
    </main>
@endsection
