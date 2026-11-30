<?php

namespace App\Services;

use App\Models\OnlineFeePayment;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentFee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Online fee payment by parents, into the SCHOOL's own Razorpay account (keys saved in School Settings).
 * The money never passes through The Digital Strokes.
 */
class SchoolPayments
{
    public function __construct(private FeeService $fees, private NotificationService $notifier) {}

    public static function ready(): bool
    {
        return Setting::get('parent_pay_enabled') === '1' && Setting::get('rzp_key_id') && Setting::get('rzp_key_secret');
    }

    public static function keyId(): string
    {
        return (string) Setting::get('rzp_key_id');
    }

    /** Razorpay order for the chosen dues. @param array<int, float> $lines student_fee_id => rupees */
    public function order(Student $student, array $lines): OnlineFeePayment
    {
        $amount = (int) round(array_sum($lines) * 100);
        $res = Http::withBasicAuth(self::keyId(), (string) Setting::get('rzp_key_secret'))->timeout(20)->asJson()
            ->post('https://api.razorpay.com/v1/orders', ['amount' => $amount, 'currency' => 'INR', 'receipt' => mb_substr('fee-'.$student->id.'-'.now()->timestamp, 0, 40),
                'notes' => ['student' => mb_substr($student->full_name, 0, 100), 'student_id' => (string) ($student->student_code ?: $student->admission_no), 'class' => $student->class_label]]);
        if (! $res->successful() || ! $res->json('id')) {
            throw new \RuntimeException('Razorpay: '.($res->json('error.description') ?: 'HTTP '.$res->status()));
        }

        return OnlineFeePayment::create(['student_id' => $student->id, 'razorpay_order_id' => $res->json('id'), 'amount' => $amount, 'lines' => $lines]);
    }

    public static function validSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) Setting::get('rzp_key_secret');

        return $secret !== '' && hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $secret), $signature);
    }

    public static function validWebhook(string $body, ?string $signature): bool
    {
        $secret = (string) Setting::get('rzp_webhook_secret');

        return $secret !== '' && $signature && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    /**
     * Payment confirmed (browser or webhook, safe to call twice): a normal fee receipt is made.
     * If a due was meanwhile paid at the school, only what is still due is used and the rest is noted for the school.
     */
    public function paid(string $orderId, ?string $paymentId): ?OnlineFeePayment
    {
        return DB::transaction(function () use ($orderId, $paymentId) {
            $o = OnlineFeePayment::where('razorpay_order_id', $orderId)->lockForUpdate()->first();
            if (! $o || $o->status === 'paid') {
                return $o;
            }
            $student = Student::findOrFail($o->student_id);
            $fees = StudentFee::where('student_id', $student->id)->whereIn('id', array_keys($o->lines))->get()->keyBy('id');
            $use = [];
            $left = 0.0;
            foreach ($o->lines as $feeId => $amt) {
                $fee = $fees->get((int) $feeId);
                $can = $fee ? min((float) $amt, $fee->balance()) : 0;
                if ($can > 0) {
                    $use[(int) $feeId] = ['amount' => $can];
                }
                $left += (float) $amt - $can;
            }
            $payment = $use ? $this->fees->collect($student, $use, ['method' => 'online', 'reference_no' => $paymentId, 'payment_date' => now()->toDateString(),
                'remarks' => 'Paid online by parent (Razorpay '.$paymentId.')'], null) : null;
            $o->update(['status' => 'paid', 'razorpay_payment_id' => $paymentId, 'payment_id' => $payment?->id,
                'note' => $left > 0.009 ? '₹'.number_format($left, 2).' was more than the dues still open; the school will adjust it.' : null]);
            if ($payment) {
                $this->notifier->paymentReceived($payment);
                if ($payment->confirmedAdmission) {
                    $this->notifier->admissionConfirmed($student->fresh());
                }
            }

            return $o->fresh();
        });
    }
}
