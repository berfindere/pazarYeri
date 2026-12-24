<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * @throws ValidationException e-posta veya şifre hatalıysa
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $provider = Auth::createUserProvider('users');
        $user = $provider?->retrieveByCredentials($request->only('email'));

        if (! $user instanceof User || ! $provider->validateCredentials($user, $request->only('password'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return response()->json(['data' => [
            'token' => $user->createToken($request->string('device_name')->toString())->plainTextToken,
            'user' => new UserResource($user),
        ]]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /**
     * Yalnızca bu cihazın jetonunu siler.
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
