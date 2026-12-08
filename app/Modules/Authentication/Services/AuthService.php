<?php

namespace App\Modules\Authentication\Services;

use App\Models\User;
use App\Shared\Exceptions\DomainException;
use App\Shared\Http\ErrorCode;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * @return array{token: string, user: User}
     */
    public function login(string $username, string $password): array
    {
        $user = User::query()->where('username', Str::lower($username))->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new DomainException(
                'These credentials do not match our records.',
                ErrorCode::Unauthenticated,
                401,
                'invalid_credentials',
            );
        }

        if (! $user->is_active) {
            throw new DomainException('This account is inactive.', ErrorCode::Forbidden, 403, 'inactive_account');
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return $this->issueToken($user);
    }

    /**
     * @return array{token: string, user: User}
     */
    public function changePassword(User $user, string $currentPassword, string $password): array
    {
        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'The current password is incorrect.',
            ]);
        }

        $user->password = $password;
        $user->save();
        $user->tokens()->delete();

        return $this->issueToken($user);
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token !== null && method_exists($token, 'delete')) {
            $token->delete();
        }
    }

    /**
     * @return array{token: string, user: User}
     */
    private function issueToken(User $user): array
    {
        $user->load('housingMembers.housing');

        return [
            'token' => $user->createToken('api')->plainTextToken,
            'user' => $user,
        ];
    }
}
