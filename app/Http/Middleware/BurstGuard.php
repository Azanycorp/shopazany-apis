<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class BurstGuard
{
    public function __construct(
        private readonly RateLimiter $limiter,
        private readonly Repository $cacheManager,
        private readonly ResponseFactory $responseFactory,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route()?->getName() ?? $request->path();
        $dimensions = $this->dimensions($request);

        try {
            $banned = $this->bannedResponse($route, $dimensions);

            if ($banned instanceof Response) {
                return $banned;
            }

            foreach ($dimensions as $dimension) {
                if (! $this->withinBudget($route, $dimension)) {
                    $this->ban($route, $dimension);

                    return $this->tooMany($this->banSeconds(), $this->maxPer60s());
                }
            }
        } catch (Throwable $error_) {
            // Fail open: rate limiting infrastructure must not break legitimate traffic.
            Log::warning('Burst guard cache unavailable; allowing request.', [
                'error' => $error_->getMessage(),
                'route' => $route,
            ]);
        }

        return $next($request);
    }

    /**
     * @param  array<int, string>  $dimensions
     */
    private function bannedResponse(string $route, array $dimensions): ?Response
    {
        foreach ($dimensions as $dimension) {
            $banKey = $this->banKey($route, $dimension);

            if ($this->cacheManager->has($banKey)) {
                return $this->tooMany($this->banTtl($banKey), $this->maxPer60s());
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    private function dimensions(Request $request): array
    {
        $user = $request->user();

        if ($user !== null) {
            return ['uid:'.$user->getAuthIdentifier()];
        }

        return ['ip:'.$request->ip()];
    }

    private function withinBudget(string $route, string $dimension): bool
    {
        $windows = [
            ['key' => "rate:{$route}:{$dimension}:5", 'max' => $this->maxPer5s(), 'decay' => 5],
            ['key' => "rate:{$route}:{$dimension}:60", 'max' => $this->maxPer60s(), 'decay' => 60],
        ];

        foreach ($windows as $window) {
            if ($this->limiter->tooManyAttempts($window['key'], $window['max'])) {
                return false;
            }
        }

        foreach ($windows as $window) {
            $this->limiter->hit($window['key'], $window['decay']);
        }

        return true;
    }

    private function ban(string $route, string $dimension): void
    {
        $banSeconds = $this->banSeconds();

        $this->cacheManager->put(
            $this->banKey($route, $dimension),
            now()->addSeconds($banSeconds)->timestamp,
            $banSeconds,
        );
    }

    private function banKey(string $route, string $dimension): string
    {
        return "ban:{$route}:{$dimension}";
    }

    private function banTtl(string $banKey): int
    {
        $ts = $this->cacheManager->get($banKey);

        return $ts ? max(0, (int) $ts - time()) : $this->banSeconds();
    }

    private function maxPer5s(): int
    {
        return max(1, (int) config('rate_limits.burst_guard.max_per_5s', 5));
    }

    private function maxPer60s(): int
    {
        return max(1, (int) config('rate_limits.burst_guard.max_per_60s', 20));
    }

    private function banSeconds(): int
    {
        return max(1, (int) config('rate_limits.burst_guard.ban_seconds', 300));
    }

    private function tooMany(int $retryAfter, int $limit): Response
    {
        return $this->responseFactory->json([
            'message' => 'Too many requests detected. Please slow down.',
        ], 429)->withHeaders([
            'Retry-After' => (string) $retryAfter,
            'X-RateLimit-Limit' => (string) $limit,
            'X-RateLimit-Remaining' => '0',
            'X-RateLimit-Reset' => (string) now()->addSeconds($retryAfter)->timestamp,
            'X-RateLimit-Reason' => 'burst-guard',
        ]);
    }
}
