<?php

namespace App\Http\Resources\V1\Teacher;

use App\Models\StudentDirectPayment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StudentDirectPayment
 */
class StudentDirectPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isFree = (float) $this->amount_egp <= 0;
        $methodValue = $this->payment_method?->value ?? 'vodafone';
        $methodEnMap = [
            'instapay' => 'InstaPay',
            'vodafone' => 'Vodafone Cash',
            'vodafone_cash' => 'Vodafone Cash',
            'cib' => 'Bank Transfer',
            'bank' => 'Bank Transfer',
            'fawry' => 'Fawry',
            'card' => 'Bank Card',
        ];
        $methodAr = $isFree ? 'تسجيل مجاني' : ($this->payment_method?->label() ?? 'فودافون كاش');
        $methodEn = $isFree ? 'Free Enrollment' : ($methodEnMap[$methodValue] ?? ucfirst($methodValue));

        $statusValue = $this->status?->value ?? 'pending';
        $statusEnMap = [
            'pending' => 'Pending Confirmation',
            'confirmed' => 'Received Direct',
            'rejected' => 'Rejected',
        ];
        $statusAr = $this->status?->label() ?? 'معلق';
        $statusEn = $statusEnMap[$statusValue] ?? ucfirst($statusValue);

        return [
            'id' => $this->uuid,
            'uuid' => $this->uuid,
            'referenceNum' => $this->reference_num,
            'amountEgp' => (float) $this->amount_egp,
            'isFree' => $isFree,
            'amount' => $isFree ? 'مجاني' : "{$this->amount_egp} ج.م",
            'method' => $methodValue,
            'methodLabelAr' => $methodAr,
            'methodAr' => $methodAr,
            'methodEn' => $methodEn,
            'studentId' => $this->student_id ? (string) $this->student_id : null,
            'studentCode' => $this->student?->student_code,
            'studentEmail' => $this->student?->email,
            'studentNameAr' => $this->student_name_ar,
            'studentNameEn' => $this->student_name_en,
            'studentPhone' => $this->student_phone,
            'courseId' => $this->course?->uuid,
            'courseNameAr' => $this->course?->title_ar ?: $this->course_name_ar,
            'courseNameEn' => $this->course?->title_en ?: ($this->course_name_en ?: $this->course_name_ar),
            'studyGroupId' => $this->studyGroup?->uuid,
            'studyGroupNameAr' => $this->studyGroup?->name_ar,
            'studyGroupNameEn' => $this->studyGroup?->name_en ?? $this->studyGroup?->name_ar,
            'receiptImagePath' => $this->receipt_image_path,
            'status' => $statusValue,
            'statusLabelAr' => $statusAr,
            'statusAr' => $statusAr,
            'statusEn' => $statusEn,
            'date' => ($this->paid_at ?? $this->created_at)?->format('Y-m-d'),
            'time' => ($this->paid_at ?? $this->created_at)?->format('H:i'),
            'paidAt' => $this->paid_at?->format('Y-m-d H:i'),
            'confirmedAt' => $this->confirmed_at?->format('Y-m-d H:i'),
            'rejectionReason' => $this->rejection_reason,
            'notes' => $this->notes,
            'createdAt' => $this->created_at?->toIso8601String(),
        ];
    }
}
