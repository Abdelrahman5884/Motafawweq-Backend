<?php

namespace App\Http\Controllers\Api\V1\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Teacher\SubscribePlanRequest;
use App\Http\Requests\V1\Teacher\ValidateCouponRequest;
use App\Http\Resources\V1\Teacher\TeacherInvoiceResource;
use App\Services\V1\AI\AiCreditService;
use App\Services\V1\Teacher\TeacherBillingService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherBillingController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected TeacherBillingService $billingService,
        protected AiCreditService $creditService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $summary = $this->billingService->getBillingSummary($request->user());

        return $this->success($summary, __('messages.billing.retrieved'));
    }

    public function validateCoupon(ValidateCouponRequest $request): JsonResponse
    {
        $code = (string) $request->validated('code');
        $orderAmount = (float) $request->validated('order_amount', 0.0);

        $result = $this->billingService->validateCoupon($code, $orderAmount);

        if (! $result['isValid']) {
            return $this->validationError(
                ['code' => [$result['messageAr']]],
                $result['messageAr']
            );
        }

        return $this->success($result, $result['messageAr']);
    }

    public function subscribe(SubscribePlanRequest $request): JsonResponse
    {
        $payload = $request->validated();
        if ($request->hasFile('receipt')) {
            $payload['receipt_file'] = $request->file('receipt');
        }

        $result = $this->billingService->subscribeOrUpgrade(
            $request->user(),
            $payload
        );

        return $this->success([
            'activeSub' => $result['activeSub'],
            'pendingRequest' => $result['pendingRequest'] ?? null,
            'requiresApproval' => (bool) ($result['requiresApproval'] ?? false),
            'status' => $result['status'] ?? 'active',
            'usage' => $result['usage'],
            'invoice' => $result['invoice'] ? new TeacherInvoiceResource($result['invoice']) : null,
        ], $result['messageAr']);
    }

    public function cancel(Request $request): JsonResponse
    {
        $result = $this->billingService->cancelSubscription($request->user());

        return $this->success([
            'activeSub' => $result['activeSub'],
            'pendingRequest' => $result['pendingRequest'] ?? null,
            'usage' => $result['usage'],
            'previousPlan' => $result['previousPlan'],
            'cancelledType' => $result['cancelledType'] ?? 'active_subscription',
        ], $result['messageAr']);
    }

    public function credits(Request $request): JsonResponse
    {
        return $this->success(
            $this->creditService->getFullWalletOverview($request->user()),
            __('messages.billing.retrieved')
        );
    }

    public function purchaseCredits(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pack_key' => ['required', 'string', 'in:pack_150,pack_600'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'sender_phone' => ['nullable', 'string', 'max:30'],
            'sender_ipa' => ['nullable', 'string', 'max:120'],
            'transaction_ref' => ['nullable', 'string', 'max:120'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
        ]);

        if ($request->hasFile('receipt')) {
            $validated['receipt_file'] = $request->file('receipt');
        }

        $result = $this->creditService->submitCreditPurchase($request->user(), $validated);

        return $this->success($result, $result['messageAr'], 201);
    }

    public function cancelCreditPurchase(Request $request): JsonResponse
    {
        $result = $this->creditService->cancelPendingCreditPurchase($request->user());

        return $this->success($result, $result['messageAr']);
    }
}
