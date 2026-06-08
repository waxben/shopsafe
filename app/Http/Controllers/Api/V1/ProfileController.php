<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\UserProfileResource;
use App\Models\UserProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $profile = $this->profileFor($request)->load('user');

        return response()->json([
            'data' => new UserProfileResource($profile),
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $profile = $this->profileFor($request);

        $profile->fill($request->validated());
        $profile->save();

        return response()->json([
            'message' => 'Profile updated successfully.',
            'data' => new UserProfileResource($profile->fresh('user')),
        ]);
    }

    private function profileFor(Request $request): UserProfile
    {
        return UserProfile::query()->firstOrCreate([
            'user_id' => $request->user()->getAuthIdentifier(),
        ]);
    }
}
