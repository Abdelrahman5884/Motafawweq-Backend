<?php

namespace App\Http\Controllers\Api\V1\Student;

use App\Http\Controllers\Api\BaseApiController;
use App\Services\V1\AI\AiCreditService;
use App\Services\V1\Student\StudentBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentBillingController extends BaseApiController
{
    public function __construct(
        protected StudentBillingService $billingService,
        protected AiCreditService $creditService
    ) {}

    public function overview(): JsonResponse
    {
        $data = $this->billingService->getBillingOverview($this->authenticatedUser());

        return $this->successResponse($data);
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'amount_egp' => ['nullable', 'numeric', 'min:0'],
        ]);

        $result = $this->billingService->validateCoupon(
            $validated['code'],
            (float) ($validated['amount_egp'] ?? 0)
        );

        return $this->successResponse($result, 'كود الخصم صالح.');
    }

    public function subscribe(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan_tier' => ['required', 'string', 'in:free,plus,pro'],
            'billing_period' => ['nullable', 'string', 'in:monthly,term,annual'],
            'payment_method' => ['nullable', 'string', 'max:30'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'sender_phone' => ['nullable', 'string', 'max:30'],
            'sender_ipa' => ['nullable', 'string', 'max:120'],
            'transaction_ref' => ['nullable', 'string', 'max:120'],
            'transaction_reference' => ['nullable', 'string', 'max:120'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if ($request->hasFile('receipt')) {
            $validated['receipt_file'] = $request->file('receipt');
        }

        $result = $this->billingService->subscribeOrUpgrade(
            $this->authenticatedUser(),
            $validated
        );

        return $this->createdResponse($result, $result['messageAr']);
    }

    public function cancel(): JsonResponse
    {
        $result = $this->billingService->cancelSubscription($this->authenticatedUser());

        return $this->successResponse($result, $result['messageAr']);
    }

    public function credits(): JsonResponse
    {
        return $this->successResponse(
            $this->creditService->getFullWalletOverview($this->authenticatedUser())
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

        $result = $this->creditService->submitCreditPurchase($this->authenticatedUser(), $validated);

        return $this->createdResponse($result, $result['messageAr']);
    }

    public function cancelCreditPurchase(): JsonResponse
    {
        $result = $this->creditService->cancelPendingCreditPurchase($this->authenticatedUser());

        return $this->successResponse($result, $result['messageAr']);
    }

    public function storePayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'group_uuid' => ['nullable', 'string'],
            'course_uuid' => ['nullable', 'string'],
            'payout_account_uuid' => ['nullable', 'string'],
            'payment_method' => ['required', 'string', 'max:30'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'receipt_image_path' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $this->billingService->createDirectPayment(
            $this->authenticatedUser(),
            $validated
        );

        return $this->createdResponse([
            'id' => $payment->uuid,
            'referenceNum' => $payment->reference_num,
            'amountEgp' => (float) $payment->amount_egp,
            'status' => $payment->status->value ?? (string) $payment->status,
            'paidAt' => $payment->paid_at?->toIso8601String(),
        ], 'تم إرسال طلب التسجيل بنجاح وهو بانتظار موافقة المعلم.');
    }
}
