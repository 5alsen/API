<?php

namespace App\Modules\Authentication\Controllers;

use App\Modules\Authentication\Requests\ChangePasswordRequest;
use App\Modules\Authentication\Requests\LoginRequest;
use App\Modules\Authentication\Resources\AuthenticatedUserResource;
use App\Modules\Authentication\Services\AuthService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends ApiController
{
    public function login(LoginRequest $request, AuthService $auth): JsonResponse
    {
        $result = $auth->login(
            $request->string('username')->toString(),
            $request->string('password')->toString(),
        );

        return $this->success([
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => new AuthenticatedUserResource($result['user']),
        ], __('messages.ok'));
    }

    public function logout(Request $request, AuthService $auth): JsonResponse
    {
        $auth->logout($request->user());

        return $this->success(null, __('messages.logged_out'));
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('housingMembers.housing');

        return $this->success(new AuthenticatedUserResource($user), __('messages.me_retrieved'));
    }

    public function changePassword(ChangePasswordRequest $request, AuthService $auth): JsonResponse
    {
        $result = $auth->changePassword(
            $request->user(),
            $request->string('current_password')->toString(),
            $request->string('password')->toString(),
        );

        return $this->success([
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => new AuthenticatedUserResource($result['user']),
        ], __('messages.password_changed'));
    }
}
