<?php

namespace App\Actions\Fortify;

use App\Models\Auth;
use App\Services\PasskeyOnlyLoginService;
use Closure;
use Core\User\Repositories\UserRepository;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

class EnsurePasswordLoginAllowed
{
    public function __construct(private PasskeyOnlyLoginService $service, private LoginRateLimiter $limiter)
    {
    }

    /**
     * Reject password authentication for accounts configured to sign in with a passkey.
     */
    public function handle($request, Closure $next)
    {
        $identifier = $request->input(Fortify::username());
        $user = app(UserRepository::class)->query()->where(Fortify::username(), $identifier)->first();

        if ($user && $this->service->enabledFor($user)) {
            // Count rejected attempts against the same login throttle as credential failures.
            $this->limiter->increment($request);

            throw ValidationException::withMessages([
                Fortify::username() => [__('Password sign-in is disabled for this account. Use a passkey.')],
            ]);
        }

        return $next($request);
    }
}
