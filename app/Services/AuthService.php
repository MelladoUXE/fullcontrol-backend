<?php

namespace App\Services;

use App\Data\Auth\AuthResponseData;
use App\Data\Auth\LoginData;
use App\Data\Auth\RegisterData;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function __construct(
        private UserRepositoryInterface $userRepository,
        private AuditService $auditService
    ) {}

    public function register(RegisterData $data): AuthResponseData
    {
        $user = $this->userRepository->create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => Hash::make($data->password),
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return AuthResponseData::fromUser($user, $token);
    }

    public function login(LoginData $data): AuthResponseData
    {
        $user = $this->userRepository->findByEmail($data->email);

        if (!$user || !Hash::check($data->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Las credenciales proporcionadas son incorrectas.'],
            ]);
        }

        // Load roles and permissions
        $user->load('roles.permissions', 'company');

        // Revocar tokens existentes del usuario
        $user->tokens()->delete();

        $token = $user->createToken('auth_token')->plainTextToken;

        // Log login action
        $this->auditService->logLogin($user->id, [
            'device' => request()->userAgent(),
        ]);

        return AuthResponseData::fromUser($user, $token);
    }

    public function logout(User $user): void
    {
        // Log logout action
        $this->auditService->logLogout($user->id);
        
        $user->currentAccessToken()->delete();
    }

    public function logoutFromAllDevices(User $user): void
    {
        $user->tokens()->delete();
    }

    public function me(User $user): AuthResponseData
    {
        // Load roles and permissions
        $user->load('roles.permissions', 'company');
        
        // Obtener el token actual
        $token = $user->currentAccessToken()->token ?? '';
        
        return AuthResponseData::fromUser($user, $token);
    }
}