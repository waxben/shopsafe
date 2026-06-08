<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\InitiatePaymentRequest;
use App\Http\Requests\Payment\PaymentWebhookRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function initiate(InitiatePaymentRequest $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->status !== 'awaiting_payment') {
            throw ValidationException::withMessages([
                'transaction' => 'This transaction is not ready for payment.',
            ]);
        }

        $payment = Payment::query()->create([
            'transaction_id' => $transaction->id,
            'provider' => 'hubtel-stub',
            'provider_reference' => $this->generateProviderReference(),
            'channel' => $request->string('channel')->toString() ?: 'mtn_momo',
            'amount' => $transaction->amount,
            'currency' => $transaction->currency,
            'status' => 'pending',
            'payer_name' => $transaction->buyer_name,
            'payer_phone' => $transaction->buyer_phone,
            'payer_email' => $transaction->buyer_email,
            'raw_payload' => null,
            'initiated_at' => now(),
        ])->load('transaction');

        return response()->json([
            'message' => 'Payment initiated successfully.',
            'data' => new PaymentResource($payment),
        ], 201);
    }

    public function webhook(PaymentWebhookRequest $request): JsonResponse
    {
        $data = $request->validated();

        $payment = DB::transaction(function () use ($data): Payment {
            $payment = Payment::query()
                ->with('transaction')
                ->where('provider_reference', $data['provider_reference'])
                ->firstOrFail();

            $payment->fill([
                'status' => $data['status'],
                'raw_payload' => $data['raw_payload'] ?? [],
                'failed_reason' => $data['failed_reason'] ?? null,
            ]);

            if ($data['status'] === 'succeeded') {
                $payment->fill([
                    'paid_at' => now(),
                    'processed_at' => now(),
                ]);

                $payment->transaction->fill([
                    'status' => 'funded',
                ])->save();
            }

            if ($data['status'] === 'failed') {
                $payment->fill([
                    'processed_at' => now(),
                ]);
            }

            $payment->save();

            return $payment->load('transaction');
        });

        return response()->json([
            'message' => 'Payment webhook processed successfully.',
            'data' => new PaymentResource($payment),
        ]);
    }

    private function generateProviderReference(): string
    {
        do {
            $reference = 'PAY-'.strtoupper(Str::random(10));
        } while (Payment::query()->where('provider_reference', $reference)->exists());

        return $reference;
    }
}
