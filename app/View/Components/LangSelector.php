<?php

namespace App\View\Components;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class LangSelector extends Component
{

    /**
     * Lang
     * @var string
     */
    public string $lang;

    /**
     * Create a new component instance.
     */
    public function __construct()
    {
        $availableLocales = array_keys(config('app.langs', []));
        $requestedLocale = request()->query('lang');
        $userLocale = request()->user()?->lang;
        $currentLocale = session('lang', $userLocale ?: config('app.locale', 'en'));

        // Persist explicit selections and keep unsupported values out of the session.
        $locale = in_array($requestedLocale, $availableLocales, true)
            ? $requestedLocale
            : (in_array($currentLocale, $availableLocales, true) ? $currentLocale : 'en');

        session()->put('lang', $locale);

        $this->lang = $locale;
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.lang-selector');
    }
}
