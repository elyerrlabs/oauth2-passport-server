<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use Laravel\Fortify\Fortify;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Actions\Fortify\EnsurePasswordLoginAllowed;
use App\Encryption\TwoFactorEncrypter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Illuminate\Encryption\Encrypter;
use Laravel\Fortify\Features;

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
        $keyGenerationCommands = ['two-factor:key-generate', 'passkeys:user-handle-secret'];
        $isGeneratingKey = $this->app->runningInConsole()
            && array_intersect($keyGenerationCommands, $_SERVER['argv'] ?? []) !== [];
        // Composer runs package:discover while building the image, before the
        // deployment environment (and its secrets) is available. Keep secret
        // validation for actual application requests and other Artisan commands.
        $isDiscoveringPackages = $this->app->runningInConsole()
            && in_array('package:discover', $_SERVER['argv'] ?? [], true);
        $shouldValidateSecrets = ! $isGeneratingKey && ! $isDiscoveringPackages;

        if ((! is_string($twoFactorKey) || $twoFactorKey === '') && $shouldValidateSecrets) {
            throw new \RuntimeException('TWO_FACTOR_ENCRYPTION_KEY has not been generated. Run php artisan two-factor:key-generate, then php artisan config:clear.');
        }

        if (is_string($twoFactorKey) && $twoFactorKey !== '') {
            if (str_starts_with($twoFactorKey, 'base64:')) {
                $twoFactorKey = base64_decode(substr($twoFactorKey, 7), true);
            }

            if (! is_string($twoFactorKey) || ! Encrypter::supported($twoFactorKey, $cipher)) {
                if ($shouldValidateSecrets) {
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

        $userHandleSecret = config('fortify.passkeys.user_handle_secret');
        if (Features::enabled(Features::passkeys()) && (! is_string($userHandleSecret) || strlen($userHandleSecret) < 32) && $shouldValidateSecrets) {
            throw new \RuntimeException('PASSKEYS_USER_HANDLE_SECRET must contain at least 32 characters. Run php artisan passkeys:user-handle-secret, then php artisan config:clear. If an invalid value is already configured, remove it before generating a replacement.');
        }

        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);
        // Keep password-only policy enforcement inside Fortify's authentication pipeline.
        config(['fortify.pipelines.login' => array_values(array_filter([
            config('fortify.limiters.login') ? null : \Laravel\Fortify\Actions\EnsureLoginIsNotThrottled::class,
            config('fortify.lowercase_usernames') ? \Laravel\Fortify\Actions\CanonicalizeUsername::class : null,
            Features::enabled(Features::twoFactorAuthentication()) ? RedirectIfTwoFactorAuthenticatable::class : null,
            EnsurePasswordLoginAllowed::class,
            \Laravel\Fortify\Actions\AttemptToAuthenticate::class,
            \Laravel\Fortify\Actions\PrepareAuthenticatedSession::class,
        ]))]);

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())) . '|' . $request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->getAuthIdentifier() ?? $request->ip());
        });
    }
}
