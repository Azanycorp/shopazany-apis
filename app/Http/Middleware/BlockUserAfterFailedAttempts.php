<?php

namespace App\Http\Middleware;

use App\Enum\UserStatus;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class BlockUserAfterFailedAttempts
{
    public function __construct(
        private readonly Repository $cacheManager,
        private readonly ResponseFactory $responseFactory,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->method() !== 'POST' || ! $request->is('*/login')) {
            return $next($request);
        }

        $email = $request->input('email');

        if (! is_string($email) || trim($email) === '') {
            return $next($request);
        }

        $email = mb_strtolower(trim($email));
        $key = 'failed_attempts_'.sha1($email);

        $user = User::where('email', $email)->first();

        if ($user && $user->status === UserStatus::BLOCKED) {
            return $this->responseFactory->json([
                'message' => 'Your account has been blocked due to too many failed attempts.',
            ], 403);
        }

        $response = $next($request);

        if ($response->getStatusCode() !== 401) {
            $this->forgetAttempts($key);

            return $response;
        }

        try {
            $attempts = (int) $this->cacheManager->get($key, 0) + 1;
            $this->cacheManager->put($key, $attempts, now()->addMinutes($this->decayMinutes()));

            if ($attempts >= $this->maxAttempts()) {
                if ($user) {
                    $user->status = UserStatus::BLOCKED;
                    $user->save();
                }

                $this->cacheManager->forget($key);

                return $this->responseFactory->json([
                    'message' => 'Your account has been blocked due to too many failed attempts.',
                ], 403);
            }
        } catch (Throwable $error_) {
            Log::warning('Failed-attempt tracking cache unavailable; allowing request.', [
                'error' => $error_->getMessage(),
            ]);
        }

        return $response;
    }

    private function forgetAttempts(string $key): void
    {
        try {
            $this->cacheManager->forget($key);
        } catch (Throwable $error_) {
            Log::warning('Failed-attempt tracking cache unavailable while resetting.', [
                'error' => $error_->getMessage(),
            ]);
        }
    }

    private function maxAttempts(): int
    {
        return max(1, (int) config('rate_limits.login_failure.max_attempts', 5));
    }

    private function decayMinutes(): int
    {
        return max(1, (int) config('rate_limits.login_failure.decay_minutes', 30));
    }
}
