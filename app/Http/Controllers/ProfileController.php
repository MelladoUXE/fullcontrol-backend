<?php

namespace App\Http\Controllers;

use App\Data\User\UpdateProfileData;
use App\Data\User\ChangePasswordData;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller
{
    public function __construct(
        private ProfileService $profileService
    ) {}

    /**
     * Get current user profile
     */
    public function show(): JsonResponse
    {
        try {
            $user = Auth::user();
            $profile = $this->profileService->getProfile($user);

            return response()->json([
                'success' => true,
                'data' => $profile,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener perfil',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update profile
     */
    public function update(UpdateProfileData $data): JsonResponse
    {
        try {
            $user = Auth::user();
            $updatedUser = $this->profileService->updateProfile($user, $data);
            $profile = $this->profileService->getProfile($updatedUser);

            return response()->json([
                'success' => true,
                'message' => 'Perfil actualizado exitosamente',
                'data' => $profile,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar perfil',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Change password
     */
    public function changePassword(ChangePasswordData $data): JsonResponse
    {
        try {
            $user = Auth::user();
            $this->profileService->changePassword($user, $data);

            return response()->json([
                'success' => true,
                'message' => 'Contraseña actualizada exitosamente',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Upload avatar
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            $user = Auth::user();
            $path = $this->profileService->uploadAvatar($user, $request->file('avatar'));

            return response()->json([
                'success' => true,
                'message' => 'Avatar actualizado exitosamente',
                'data' => [
                    'avatar' => asset('storage/' . $path),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al subir avatar',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Delete avatar
     */
    public function deleteAvatar(): JsonResponse
    {
        try {
            $user = Auth::user();
            $this->profileService->deleteAvatar($user);

            return response()->json([
                'success' => true,
                'message' => 'Avatar eliminado exitosamente',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar avatar',
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Update notification preferences
     */
    public function updateNotificationPreferences(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'email_notifications' => 'boolean',
                'push_notifications' => 'boolean',
                'approval_notifications' => 'boolean',
                'rejection_notifications' => 'boolean',
                'reminder_notifications' => 'boolean',
            ]);

            $user = Auth::user();
            $updatedUser = $this->profileService->updateNotificationPreferences(
                $user,
                $request->all()
            );
            $profile = $this->profileService->getProfile($updatedUser);

            return response()->json([
                'success' => true,
                'message' => 'Preferencias actualizadas exitosamente',
                'data' => $profile,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al actualizar preferencias',
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
