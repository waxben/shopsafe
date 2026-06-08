<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\AcceptTransactionRequest;
use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Http\Requests\Transaction\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $transactions = Transaction::query()
            ->with(['seller', 'buyer', 'items'])
            ->where('seller_id', $request->user()->getAuthIdentifier())
            ->latest()
            ->get();

        return response()->json([
            'data' => TransactionResource::collection($transactions),
        ]);
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $data = $request->validated();

        $transaction = DB::transaction(function () use ($data, $request): Transaction {
            $reference = $this->generateReference();
            $amount = $this->calculateAmount($data['items']);

            $transaction = Transaction::query()->create([
                'reference' => $reference,
                'seller_id' => $request->user()->getAuthIdentifier(),
                'item_name' => $data['item_name'],
                'description' => $data['description'] ?? null,
                'amount' => $amount,
                'currency' => strtoupper($data['currency'] ?? 'GHS'),
                'delivery_duration_days' => $data['delivery_duration_days'] ?? null,
                'status' => 'awaiting_buyer',
            ]);

            $this->syncItems($transaction, $data['items']);

            return $transaction->load(['seller', 'buyer', 'items']);
        });

        return response()->json([
            'message' => 'Transaction created successfully.',
            'data' => new TransactionResource($transaction),
        ], 201);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        return response()->json([
            'data' => new TransactionResource($transaction->load(['seller', 'buyer', 'items'])),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        $this->ensureSellerCanUpdate($request, $transaction);

        $data = $request->validated();

        $transaction = DB::transaction(function () use ($transaction, $data): Transaction {
            $transaction->fill([
                'item_name' => $data['item_name'] ?? $transaction->item_name,
                'description' => array_key_exists('description', $data) ? $data['description'] : $transaction->description,
                'currency' => strtoupper($data['currency'] ?? $transaction->currency),
                'delivery_duration_days' => $data['delivery_duration_days'] ?? $transaction->delivery_duration_days,
                'amount' => isset($data['items']) ? $this->calculateAmount($data['items']) : $transaction->amount,
            ]);
            $transaction->save();

            if (isset($data['items'])) {
                $transaction->items()->delete();
                $this->syncItems($transaction, $data['items']);
            }

            return $transaction->load(['seller', 'buyer', 'items']);
        });

        return response()->json([
            'message' => 'Transaction updated successfully.',
            'data' => new TransactionResource($transaction),
        ]);
    }

    public function accept(AcceptTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->status !== 'awaiting_buyer') {
            throw ValidationException::withMessages([
                'transaction' => 'This transaction can no longer be accepted.',
            ]);
        }

        $transaction->fill([
            'buyer_name' => $request->string('buyer_name')->toString(),
            'buyer_phone' => $request->string('buyer_phone')->toString(),
            'buyer_email' => $request->input('buyer_email'),
            'status' => 'awaiting_payment',
            'accepted_at' => now(),
        ]);
        $transaction->save();

        return response()->json([
            'message' => 'Transaction accepted successfully.',
            'data' => new TransactionResource($transaction->load(['seller', 'buyer', 'items'])),
        ]);
    }

    private function ensureSellerCanUpdate(Request $request, Transaction $transaction): void
    {
        abort_unless($transaction->seller_id === $request->user()->getAuthIdentifier(), 403);

        if ($transaction->status !== 'awaiting_buyer') {
            throw ValidationException::withMessages([
                'transaction' => 'This transaction can no longer be updated.',
            ]);
        }
    }

    private function generateReference(): string
    {
        do {
            $reference = 'TRX-'.strtoupper(Str::random(8));
        } while (Transaction::query()->where('reference', $reference)->exists());

        return $reference;
    }

    /**
     * @param  array<int, array{name: string, description?: string|null, quantity: int, unit_price: numeric}>  $items
     */
    private function syncItems(Transaction $transaction, array $items): void
    {
        foreach ($items as $item) {
            $transaction->items()->create([
                'name' => $item['name'],
                'description' => $item['description'] ?? null,
                'quantity' => (int) $item['quantity'],
                'unit_price' => $item['unit_price'],
                'line_total' => round(((float) $item['quantity']) * ((float) $item['unit_price']), 2),
            ]);
        }
    }

    /**
     * @param  array<int, array{name: string, description?: string|null, quantity: int, unit_price: numeric}>  $items
     */
    private function calculateAmount(array $items): float
    {
        return array_reduce($items, static function (float $carry, array $item): float {
            return $carry + round(((float) $item['quantity']) * ((float) $item['unit_price']), 2);
        }, 0.0);
    }
}
