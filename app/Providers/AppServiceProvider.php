<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Observers\OrderObserver;
use App\Observers\ProductObserver;
use App\Observers\UserObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Password::defaults(function () {
            return Password::min(8)
                ->letters()
                ->mixedCase()
                ->numbers()
                ->symbols()
                ->uncompromised();
        });

        $this->configureRateLimiting();

        User::observe(UserObserver::class);
        Order::observe(OrderObserver::class);
        Product::observe(ProductObserver::class);

        $this->configureCommands();
        $this->configureModels();
        $this->configureUrl();
    }

    /**
     * Register the application's named rate limiters.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('apis', function (Request $request): Limit {
            $limits = (array) config('rate_limits.limiters.apis', []);

            if ($request->user() !== null) {
                return Limit::perMinute((int) ($limits['authenticated'] ?? 60))
                    ->by($this->authenticatedKey($request));
            }

            return Limit::perMinute((int) ($limits['guest'] ?? 60))
                ->by($this->ipKey($request));
        });

        RateLimiter::for('auth', function (Request $request): Limit|array {
            $limits = (array) config('rate_limits.limiters.auth', []);

            return $this->emailAndIpLimiters(
                $request,
                (int) ($limits['login'] ?? 10),
                (int) ($limits['ip'] ?? 30),
                'auth',
            );
        });

        RateLimiter::for('registration', function (Request $request): Limit|array {
            $limits = (array) config('rate_limits.limiters.registration', []);

            return $this->emailAndIpLimiters(
                $request,
                (int) ($limits['attempts'] ?? 6),
                (int) ($limits['ip'] ?? 20),
                'registration',
            );
        });

        RateLimiter::for('password-reset', function (Request $request): Limit|array {
            $limits = (array) config('rate_limits.limiters.password-reset', []);

            return $this->emailAndIpLimiters(
                $request,
                (int) ($limits['attempts'] ?? 6),
                (int) ($limits['ip'] ?? 20),
                'password-reset',
            );
        });

        RateLimiter::for('verification', function (Request $request): Limit|array {
            $limits = (array) config('rate_limits.limiters.verification', []);

            return $this->emailAndIpLimiters(
                $request,
                (int) ($limits['attempts'] ?? 5),
                (int) ($limits['ip'] ?? 15),
                'verification',
            );
        });

        RateLimiter::for('payment', function (Request $request): Limit {
            $limits = (array) config('rate_limits.limiters.payment', []);

            if ($request->user() !== null) {
                return Limit::perMinute((int) ($limits['authenticated'] ?? 30))
                    ->by($this->authenticatedKey($request));
            }

            return Limit::perMinute((int) ($limits['guest'] ?? 10))
                ->by($this->ipKey($request));
        });

        RateLimiter::for('public', function (Request $request): Limit {
            $limits = (array) config('rate_limits.limiters.public', []);

            if ($request->user() !== null) {
                return Limit::perMinute((int) ($limits['authenticated'] ?? 120))
                    ->by($this->authenticatedKey($request));
            }

            return Limit::perMinute((int) ($limits['guest'] ?? 120))
                ->by($this->ipKey($request));
        });

        RateLimiter::for('webhook', function (Request $request): Limit {
            $limits = (array) config('rate_limits.limiters.webhook', []);

            return Limit::perMinute((int) ($limits['attempts'] ?? 300))
                ->by('paystack:'.$request->ip());
        });
    }

    /**
     * Build a per-email/per-IP limiter plus a higher shared-IP safety net.
     *
     * Shared IP addresses are guarded by a looser cap so legitimate users
     * behind a NAT are not penalised by one another's traffic.
     *
     * @return Limit|array<int, Limit>
     */
    private function emailAndIpLimiters(Request $request, int $attempts, int $ipAttempts, string $prefix): Limit|array
    {
        $email = $this->normalizedEmail($request);

        if ($email === '') {
            return Limit::perMinute($attempts)->by($this->ipKey($request));
        }

        return [
            Limit::perMinute($attempts)->by($prefix.':'.$email.'|'.$request->ip()),
            Limit::perMinute($ipAttempts)->by($this->ipKey($request)),
        ];
    }

    private function normalizedEmail(Request $request): string
    {
        $email = $request->input('email');

        if (! is_string($email)) {
            return '';
        }

        return mb_strtolower(trim($email));
    }

    private function authenticatedKey(Request $request): string
    {
        return 'user:'.$request->user()?->getAuthIdentifier();
    }

    private function ipKey(Request $request): string
    {
        return 'ip:'.$request->ip();
    }

    /**
     * Configure the application's command.
     */
    private function configureCommands(): void
    {
        DB::prohibitDestructiveCommands(
            $this->app->isProduction(),
        );
    }

    /**
     * Configure the application's models.
     */
    private function configureModels(): void
    {
        Model::shouldBeStrict();
        Model::automaticallyEagerLoadRelationships();
    }

    /**
     * Configure the application's URL.
     */
    private function configureUrl(): void
    {
        URL::formatScheme(true);
    }
}
