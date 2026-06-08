<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kyc\StoreKycRequest;
use App\Http\Resources\KycVerificationResource;
use App\Models\KycVerification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class KycController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $kycVerification = KycVerification::query()
            ->with('user')
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->first();

        return response()->json([
            'data' => $kycVerification ? new KycVerificationResource($kycVerification) : null,
        ]);
    }

    public function store(StoreKycRequest $request): JsonResponse
    {
        $user = $request->user();

        $existingVerification = KycVerification::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->first();

        if ($existingVerification?->status === 'approved') {
            throw ValidationException::withMessages([
                'kyc' => 'Your KYC has already been approved.',
            ]);
        }

        if ($existingVerification !== null) {
            $this->deleteFiles($existingVerification);
        }

        $data = $request->validated();

        $kycVerification = KycVerification::query()->updateOrCreate(
            ['user_id' => $user->getAuthIdentifier()],
            [
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'ghana_card_number' => $data['ghana_card_number'],
                'address_line_one' => $data['address_line_one'],
                'address_line_two' => $data['address_line_two'] ?? null,
                'city' => $data['city'],
                'region' => $data['region'],
                'country' => $data['country'],
                'selfie_path' => $request->file('selfie')->store('kyc', 'public'),
                'id_front_path' => $request->file('id_front')->store('kyc', 'public'),
                'id_back_path' => $request->file('id_back')->store('kyc', 'public'),
                'status' => 'pending',
                'rejection_reason' => null,
                'submitted_at' => now(),
                'reviewed_at' => null,
            ]
        );

        return response()->json([
            'message' => 'KYC submitted successfully.',
            'data' => new KycVerificationResource($kycVerification->load('user')),
        ], 201);
    }

    private function deleteFiles(KycVerification $kycVerification): void
    {
        foreach ([
            $kycVerification->selfie_path,
            $kycVerification->id_front_path,
            $kycVerification->id_back_path,
        ] as $path) {
            if (is_string($path) && $path !== '') {
                Storage::disk('public')->delete($path);
            }
        }
    }
}
