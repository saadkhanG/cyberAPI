<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppUserResource;
use App\Models\AppUser;
use App\Services\Firebase\FirebaseTokenVerifier;
use App\Services\Firebase\InvalidFirebaseToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class AuthController extends Controller
{
    /** Exchange a Firebase ID token for an API token. */
    public function login(Request $request, FirebaseTokenVerifier $verifier): JsonResponse
    {
        $data = $request->validate([
            'id_token' => ['required', 'string', 'max:8192'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $claims = $verifier->verify($data['id_token']);
        } catch (InvalidFirebaseToken) {
            return response()->json(['message' => 'Invalid or expired Firebase token.'], 401);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => 'Login is temporarily unavailable.'], 503);
        }

        $user = AppUser::firstOrNew(['firebase_uid' => $claims->sub]);

        // Some providers omit fields on later logins, so never overwrite a value with nothing.
        $user->fill(array_filter([
            'name' => $claims->name ?? null,
            'email' => $claims->email ?? null,
            'phone' => $claims->phone_number ?? null,
            'avatar_url' => $claims->picture ?? null,
            'provider' => $claims->firebase->sign_in_provider ?? null,
        ]));
        $user->last_login_at = now();
        $user->save();

        $device = $data['device_name'] ?? 'mobile';

        // One live token per device name.
        $user->tokens()->where('name', $device)->delete();

        return response()->json([
            'token' => $user->createToken($device)->plainTextToken,
            'token_type' => 'Bearer',
            'user' => new AppUserResource($user),
        ]);
    }

    public function me(Request $request): AppUserResource
    {
        return new AppUserResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
