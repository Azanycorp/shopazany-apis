<?php

use App\Http\Middleware\AgriEcomSeller;
use App\Http\Middleware\AuthCheck;
use App\Http\Middleware\AuthGates;
use App\Http\Middleware\B2BAgriEcomBuyer;
use App\Http\Middleware\B2BAgriEcomSeller;
use App\Http\Middleware\B2BBuyer;
use App\Http\Middleware\B2BSeller;
use App\Http\Middleware\BlockUserAfterFailedAttempts;
use App\Http\Middleware\BurstGuard;
use App\Http\Middleware\BuyerAuthMiddleware;
use App\Http\Middleware\CheckUserCountry;
use App\Http\Middleware\CheckWalletBalance;
use App\Http\Middleware\EnsureUserIsOwner;
use App\Http\Middleware\LogApiRequests;
use App\Http\Middleware\SellerAuthMiddleware;
use App\Http\Middleware\SuperAdminCheck;
use App\Http\Middleware\TransactionReplayShield;
use App\Http\Middleware\ValidateHeader;
use App\Support\SensitiveDataRedactor;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Spatie\ResponseCache\Middlewares\CacheResponse;
use Spatie\ResponseCache\Middlewares\DoNotCacheResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')
                ->prefix('api/admin')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->appendToGroup('auth-gates', [
            AuthGates::class,
        ]);
        $middleware->appendToGroup('api', LogApiRequests::class);

        $middleware->alias([
            'check.wallet' => CheckWalletBalance::class,
            'buyer.auth' => BuyerAuthMiddleware::class,
            'seller.auth' => SellerAuthMiddleware::class,
            'b2b_seller.auth' => B2BSeller::class,
            'b2b_buyer.auth' => B2BBuyer::class,
            'login.attempt' => BlockUserAfterFailedAttempts::class,
            'check.user.country' => CheckUserCountry::class,
            'cacheResponse' => CacheResponse::class,
            'doNotCacheResponse' => DoNotCacheResponse::class,
            'auth.check' => AuthCheck::class,
            'validate.header' => ValidateHeader::class,
            'ensure.user' => EnsureUserIsOwner::class,
            'role.super_admin' => SuperAdminCheck::class,
            'tx.replay' => TransactionReplayShield::class,
            'burst.guard' => BurstGuard::class,
            'agriecom_seller.auth' => AgriEcomSeller::class,
            'b2b_agriecom_seller.auth' => B2BAgriEcomSeller::class,
            'b2b_agriecom_buyer.auth' => B2BAgriEcomBuyer::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->reportable(function (Throwable $e) {
            Log::channel('slack')->error($e->getMessage(), [
                'file' => $e->getFile(),
                'Line' => $e->getLine(),
                'code' => $e->getCode(),
                'url' => request()->fullUrl(),
                'input' => SensitiveDataRedactor::redact(request()->all()),
            ]);
        });

        $exceptions->renderable(function (NotFoundHttpException $e, $request) {
            // Handle JSON request 404's
            if ($request->json()) {
                return response()->json(['message' => 'Resource was not Found'], 404);
            }
            throw $e;
        });

        $exceptions->shouldRenderJsonWhen(function ($request) {
            return $request->is('api/*') || $request->expectsJson();
        });
    })->create();
