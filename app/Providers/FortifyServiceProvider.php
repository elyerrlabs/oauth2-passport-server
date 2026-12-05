<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use Laravel\Fortify\Fortify;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Encryption\TwoFactorEncrypter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Illuminate\Encryption\Encrypter;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $twoFactorKey = config('fortify.two_factor.key');
        $cipher = config('fortify.two_factor.cipher', 'AES-256-CBC');
        $isGeneratingKey = $this->app->runningInConsole()
            && in_array('two-factor:key-generate', $_SERVER['argv'] ?? [], true);

        if ((! is_string($twoFactorKey) || $twoFactorKey === '') && ! $isGeneratingKey) {
            throw new \RuntimeException('TWO_FACTOR_ENCRYPTION_KEY has not been generated. Run php artisan two-factor:key-generate, then php artisan config:clear.');
        }

        if (is_string($twoFactorKey) && $twoFactorKey !== '') {
            if (str_starts_with($twoFactorKey, 'base64:')) {
                $twoFactorKey = base64_decode(substr($twoFactorKey, 7), true);
            }

            if (! is_string($twoFactorKey) || ! Encrypter::supported($twoFactorKey, $cipher)) {
                if (! $isGeneratingKey) {
                    throw new \RuntimeException('TWO_FACTOR_ENCRYPTION_KEY is invalid for the configured cipher. Remove the invalid value, run php artisan two-factor:key-generate, then run php artisan config:clear.');
                }
            } else {
                Fortify::encryptUsing(new TwoFactorEncrypter(
                    $twoFactorKey,
                    $cipher,
                    Crypt::getFacadeRoot(),
                ));
            }
        }

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())) . '|' . $request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}
