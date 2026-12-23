<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateHeader
{
    public function __construct(
        private readonly Repository $repository,
        private readonly ResponseFactory $responseFactory) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $headerName = $this->repository->get('security.header_key', 'X-SHPAZY-AUTH');
        $expectedValue = $this->repository->get('security.header_value');

        $receivedValue = $request->header($headerName);

        if (! is_string($receivedValue) || $receivedValue === '') {
            return $this->responseFactory->json(['error' => 'Unauthorized access. Missing required header.'], 401);
        }

        if (! is_string($expectedValue) || $expectedValue === '' || ! hash_equals($expectedValue, $receivedValue)) {
            return $this->responseFactory->json(['error' => 'Unauthorized access. Invalid header value.'], 401);
        }

        return $next($request);
    }
}
