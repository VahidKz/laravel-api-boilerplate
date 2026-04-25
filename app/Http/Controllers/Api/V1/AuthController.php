<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserSummaryResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        $viewerRole = Role::query()->where('name', 'viewer')->firstOrFail();

        $user = DB::transaction(function () use ($request, $viewerRole) {
            $user = User::query()->create($request->validated());
            $user->roles()->sync([$viewerRole->id]);

            return $user->load('roles');
        });

        $token = auth('api')->login($user);

        return $this->tokenResponse($token, $user, 'User registered successfully.', Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        if (! $token = auth('api')->attempt($credentials)) {
            return $this->errorResponse(
                'Invalid credentials supplied for authentication.',
                Response::HTTP_UNAUTHORIZED,
                ['email' => ['These credentials do not match our records.']]
            );
        }

        /** @var User $user */
        $user = auth('api')->user()->load('roles');

        return $this->tokenResponse($token, $user, 'User authenticated successfully.');
    }

    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        /** @var User $user */
        $user = auth('api')->setToken($token)->user()->load('roles');

        return $this->tokenResponse($token, $user, 'Token refreshed successfully.');
    }

    public function logout(): JsonResponse
    {
        auth('api')->logout(true);

        return $this->successResponse(null, 'Token invalidated successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user()->load('roles');

        return $this->successResponse([
            'user' => (new UserSummaryResource($user))->resolve(),
        ], 'Authenticated user retrieved successfully.');
    }

    private function tokenResponse(string $token, User $user, string $message, int $status = 200): JsonResponse
    {
        return $this->successResponse([
            'user' => (new UserSummaryResource($user))->resolve(),
            'authorization' => [
                'token_type' => 'bearer',
                'access_token' => $token,
                'expires_in' => auth('api')->factory()->getTTL() * 60,
                'refresh_ttl' => (int) config('jwt.refresh_ttl') * 60,
            ],
        ], $message, $status);
    }
}

