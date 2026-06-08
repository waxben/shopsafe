<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dispute\ResolveDisputeRequest;
use App\Http\Requests\Dispute\StoreDisputeEvidenceRequest;
use App\Http\Requests\Dispute\StoreDisputeMessageRequest;
use App\Http\Requests\Dispute\StoreDisputeRequest;
use App\Http\Resources\DisputeResource;
use App\Models\Dispute;
use App\Models\DisputeEvidence;
use App\Models\DisputeMessage;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DisputeController extends Controller
{
    public function show(Dispute $dispute): JsonResponse
    {
        return response()->json([
            'data' => new DisputeResource($dispute->load([
                'transaction',
                'openedBy',
                'resolvedBy',
                'messages.user',
                'evidence.user',
            ])),
        ]);
    }

    public function store(StoreDisputeRequest $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->status !== 'funded') {
            throw ValidationException::withMessages([
                'transaction' => 'Only funded transactions can be disputed.',
            ]);
        }

        if ($transaction->disputes()->exists()) {
            throw ValidationException::withMessages([
                'transaction' => 'This transaction already has an open dispute.',
            ]);
        }

        $this->ensureTransactionParticipant($request, $transaction);

        $dispute = Dispute::query()->create([
            'reference' => $this->generateReference(),
            'transaction_id' => $transaction->id,
            'opened_by_user_id' => $request->user()->getAuthIdentifier(),
            'reason' => $request->string('reason')->toString(),
            'status' => 'open',
            'outcome' => null,
            'resolved_by_user_id' => null,
            'resolved_at' => null,
        ])->load([
            'transaction',
            'openedBy',
            'resolvedBy',
            'messages.user',
            'evidence.user',
        ]);

        $transaction->fill([
            'status' => 'disputed',
        ])->save();

        return response()->json([
            'message' => 'Dispute opened successfully.',
            'data' => new DisputeResource($dispute),
        ], 201);
    }

    public function addMessage(StoreDisputeMessageRequest $request, Dispute $dispute): JsonResponse
    {
        $this->ensureParticipant($request, $dispute);

        DisputeMessage::query()->create([
            'dispute_id' => $dispute->id,
            'user_id' => $request->user()->getAuthIdentifier(),
            'message' => $request->string('message')->toString(),
        ]);

        return response()->json([
            'message' => 'Message added successfully.',
            'data' => new DisputeResource($dispute->load([
                'transaction',
                'openedBy',
                'resolvedBy',
                'messages.user',
                'evidence.user',
            ])),
        ]);
    }

    public function addEvidence(StoreDisputeEvidenceRequest $request, Dispute $dispute): JsonResponse
    {
        $this->ensureParticipant($request, $dispute);

        $file = $request->file('file');

        $evidence = DisputeEvidence::query()->create([
            'dispute_id' => $dispute->id,
            'user_id' => $request->user()->getAuthIdentifier(),
            'file_path' => $file->store('disputes', 'public'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: $file->getMimeType() ?: 'application/octet-stream',
        ]);

        return response()->json([
            'message' => 'Evidence uploaded successfully.',
            'data' => new DisputeResource($dispute->load([
                'transaction',
                'openedBy',
                'resolvedBy',
                'messages.user',
                'evidence.user',
            ])),
        ], 201);
    }

    public function resolve(ResolveDisputeRequest $request, Dispute $dispute): JsonResponse
    {
        $transaction = $dispute->transaction()->firstOrFail();
        $user = $request->user();

        abort_unless($user?->getAuthIdentifier() === $transaction->seller_id, 403);

        if ($dispute->status !== 'open') {
            throw ValidationException::withMessages([
                'dispute' => 'This dispute has already been resolved.',
            ]);
        }

        $data = $request->validated();

        DB::transaction(function () use ($dispute, $transaction, $data, $user): void {
            $dispute->fill([
                'status' => 'resolved',
                'outcome' => $data['outcome'],
                'resolved_by_user_id' => $user->getAuthIdentifier(),
                'resolved_at' => now(),
            ])->save();

            $transaction->fill([
                'status' => $data['outcome'] === 'refund' ? 'refunded' : 'released',
            ])->save();
        });

        return response()->json([
            'message' => 'Dispute resolved successfully.',
            'data' => new DisputeResource($dispute->load([
                'transaction',
                'openedBy',
                'resolvedBy',
                'messages.user',
                'evidence.user',
            ])),
        ]);
    }

    private function ensureParticipant(Request $request, Dispute $dispute): void
    {
        $transaction = $dispute->transaction()->firstOrFail();

        abort_unless($this->isTransactionParticipant($request, $transaction) || $request->user()->getAuthIdentifier() === $dispute->opened_by_user_id, 403);
    }

    private function ensureTransactionParticipant(Request $request, Transaction $transaction): void
    {
        abort_unless($this->isTransactionParticipant($request, $transaction), 403);
    }

    private function isTransactionParticipant(Request $request, Transaction $transaction): bool
    {
        $user = $request->user();

        if ($user === null) {
            return false;
        }

        if ($user->getAuthIdentifier() === $transaction->seller_id) {
            return true;
        }

        return $transaction->buyer_email !== null && strcasecmp($user->email, $transaction->buyer_email) === 0;
    }

    private function generateReference(): string
    {
        do {
            $reference = 'DSP-'.strtoupper(Str::random(8));
        } while (Dispute::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
