<?php

namespace App\Services\Payment;

use App\Enum\PaymentType;
use App\Enum\Type;
use App\Http\Resources\PaymentVerifyResource;
use App\Models\Bank;
use App\Models\PaymentService as ModelPaymentService;
use App\Services\Auth\Auth;
use App\Services\Auth\RequestOptions;
use App\Services\Payment\AuthorizeNet\ChargeCardService;
use App\Trait\HttpResponse;
use App\Trait\Transfer;
use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    use HttpResponse, Transfer;

    public function __construct(
        protected ChargeCardService $chargeCardService,
        private readonly AuthManager $authManager,
        private readonly Repository $cacheManager,
        private readonly ResponseFactory $responseFactory
    ) {}

    public function processPayment(Request $request)
    {
        [$processor, $details] = match ($request->payment_method) {
            PaymentType::PAYSTACK => [
                new PaystackPaymentProcessor,
                PaymentDetailsService::paystackPayDetails($request),
            ],
            PaymentType::B2B_PAYSTACK => [
                new B2BPaystackPaymentProcessor,
                PaymentDetailsService::b2bPaystackPayDetails($request),
            ],
            default => throw new \InvalidArgumentException(
                "Unsupported payment method: {$request->payment_method}"
            ),
        };

        if (isset($details['status']) && $details['status'] === false) {
            return $this->error(null, $details['message'], 400);
        }

        $paymentService = new HandlePaymentService($processor);

        $response = $paymentService->process($details);

        if (isset($response['status']) && $response['status'] === false) {
            return $this->error(null, $response['message'], 400);
        }

        return $response;
    }

    public function webhook(Request $request)
    {
        if (! $this->hasValidWebhookSignature($request)) {
            Log::warning('Rejected Paystack webhook with an invalid signature.', [
                'ip' => $request->ip(),
            ]);

            return $this->error(null, 'Invalid webhook signature.', 401);
        }

        $event = $request->all();

        if (! isset($event['data'])) {
            return $this->error(null, 'Invalid payload', 400);
        }

        PaystackEventHandler::handle($event);

        return $this->responseFactory->json(['status' => true], 200);
    }

    private function hasValidWebhookSignature(Request $request): bool
    {
        $secret = $this->paystackWebhookSecret();
        $signature = $request->header('x-paystack-signature');

        if ($secret === '' || ! is_string($signature) || $signature === '') {
            return false;
        }

        $computed = hash_hmac('sha512', $request->getContent(), $secret);

        return hash_equals($computed, $signature);
    }

    private function paystackWebhookSecret(): string
    {
        $secret = config('services.paystack.webhook_secret');

        if (is_string($secret) && $secret !== '') {
            return $secret;
        }

        $fallback = config('services.paystack.mode') === 'live'
            ? config('services.paystack.live_sk')
            : config('services.paystack.test_sk');

        return is_string($fallback) ? $fallback : '';
    }

    public function verifyPayment(int $userId, string $ref)
    {
        $currentUserId = $this->authManager->id();

        if ($currentUserId != $userId) {
            return $this->error(null, 'Unauthorized action.', 401);
        }

        if ($ref == null || ! preg_match('/^[A-Za-z0-9]{10,30}$/', $ref)) {
            return $this->error(null, 'Invalid payment reference.', 400);
        }

        $url = config('services.payment_service.url')."/paystack/verify/{$ref}";
        $service = resolve(Auth::class);

        $response = $service->get($url);

        if ($response->failed()) {
            return [
                'status' => false,
                'message' => $response['message'] ?? 'Failed to verify payment',
                'data' => null,
            ];
        }

        $data = new PaymentVerifyResource((object) $response->json());

        return $this->success($data, 'Payment verify status');
    }

    public function approveTransfer(Request $request)
    {
        $data = $request->data;

        // $payload = json_decode($request->getContent(), true);
        // $transfers = data_get($payload, 'data.transfers', []);

        // if (blank($transfers) || !is_array($transfers)) {
        //     Log::warning('No transfers found in approval payload:', $payload);

        //     return $this->responseFactory->json(['message' => 'Invalid transfer request'], 400);
        // }

        if (blank($data) || ! is_array($data)) {
            Log::warning('No transfers found in approval payload:', $data);

            return $this->responseFactory->json(['message' => 'Invalid transfer request'], 400);
        }

        foreach ($data as $transfer) {
            $isValid = $this->isValidTransferRequest([
                'reference' => $transfer['reference'] ?? null,
                'amount' => $transfer['amount'] ?? null,
                'recipient' => $transfer['recipient']['recipientCode'] ?? null,
            ]);

            if (! $isValid) {
                return $this->responseFactory->json(['message' => 'Invalid transfer request'], 400);
            }
        }

        return $this->responseFactory->json(['message' => 'Transfer approved'], 200);
    }

    public function authorizeNetCard(Request $request)
    {
        $data = $request->all();

        if (\in_array($request->type, [Type::B2B->value, Type::AGRIECOM_B2B->value])) {
            return $this->chargeCardService->processB2BPayment($data);
        }

        return $this->chargeCardService->processPayment($data);
    }

    public function getPaymentMethod(int $countryId)
    {
        $services = ModelPaymentService::whereHas('countries', function (Builder $q) use ($countryId): void {
            $q->where('country_id', $countryId);
        })->with('countries')->get();

        $data = $services->map(function ($service): array {
            return [
                'id' => $service->id,
                'name' => $service->name,
                'slug' => $service->slug,
            ];
        });

        return $this->success($data, 'Payment methods');
    }

    public function getBanks()
    {
        $banks = $this->cacheManager->remember('banks_list', 43200, function () {
            $banks = Bank::select('id', 'name', 'slug', 'code')->get();

            if ($banks->isNotEmpty()) {
                return $banks;
            }

            return null;
        });

        if (blank($banks)) {
            return $this->error(null, 'No banks found', 404);
        }

        return $this->success($banks, 'Banks retrieved successfully');
    }

    public function accountLookUp(Request $request): array
    {
        $httpService = resolve(Auth::class);
        $url = config('services.payment_service.url').'/paystack/account/lookup';

        try {
            $response = $httpService->post(
                $url,
                new RequestOptions(
                    data: [
                        'account_number' => $request->account_number,
                        'bank_code' => $request->bank_code,
                    ],
                )
            );

            if ($response->failed()) {
                return [
                    'status' => false,
                    'message' => $response['message'] ?? 'Invalid response format',
                ];
            }

            $data = $response->json();

            return [
                'status' => true,
                'data' => $data,
            ];
        } catch (\Throwable $th) {
            return [
                'status' => false,
                'message' => $th->getMessage(),
            ];
        }
    }
}
