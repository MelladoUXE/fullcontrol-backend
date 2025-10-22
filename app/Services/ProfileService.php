<?php

namespace App\Services;

use App\Models\User;
use App\Data\User\UpdateProfileData;
use App\Data\User\ChangePasswordData;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileService
{
    public function updateProfile(User $user, UpdateProfileData $data): User
    {
        $updateData = array_filter($data->toArray(), fn($value) => $value !== null);
        
        $user->update($updateData);
        
        return $user->fresh();
    }

    public function changePassword(User $user, ChangePasswordData $data): bool
    {
        // Verify current password
        if (!Hash::check($data->current_password, $user->password)) {
            throw new \Exception('La contraseña actual es incorrecta');
        }

        // Verify password confirmation
        if ($data->new_password !== $data->new_password_confirmation) {
            throw new \Exception('Las contraseñas no coinciden');
        }

        // Update password
        $user->update([
            'password' => Hash::make($data->new_password),
        ]);

        return true;
    }

    public function uploadAvatar(User $user, $file): string
    {
        // Delete old avatar if exists
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Store new avatar
        $path = $file->store('avatars', 'public');

        // Update user
        $user->update(['avatar' => $path]);

        return $path;
    }

    public function deleteAvatar(User $user): bool
    {
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $user->update(['avatar' => null]);
        }

        return true;
    }

    public function updateNotificationPreferences(User $user, array $preferences): User
    {
        $user->update([
            'notification_preferences' => $preferences,
        ]);

        return $user->fresh();
    }

    public function getProfile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'avatar' => $user->avatar ? Storage::url($user->avatar) : null,
            'role' => $user->role,
            'company_id' => $user->company_id,
            'company_name' => $user->company?->name,
            'notification_preferences' => $user->notification_preferences ?? [
                'email_notifications' => true,
                'push_notifications' => true,
                'approval_notifications' => true,
                'rejection_notifications' => true,
                'reminder_notifications' => true,
            ],
            'timezone' => $user->timezone,
            'language' => $user->language,
            'is_active' => $user->is_active,
            'created_at' => $user->created_at,
        ];
    }
}
