<?php

namespace App\Services;

use App\Data\Auth\UserData;
use App\Data\User\CreateUserData;
use App\Data\User\UpdateUserData;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}
    
    /**
     * Get all users (admin only)
     */
    public function getAllUsers(): array
    {
        if (!Auth::user()->isAdmin()) {
            throw new \Exception('Unauthorized. Only admins can view all users.');
        }
        
        $users = $this->userRepository->getAll();
        return $users->map(fn($user) => UserData::from($user))->toArray();
    }
    
    /**
     * Get users by company
     */
    public function getUsersByCompany(?int $companyId = null): array
    {
        $companyId = $companyId ?? Auth::user()->company_id;
        
        // Only admin or managers of the same company can view
        if (!Auth::user()->canManageUsers() || (Auth::user()->company_id !== $companyId && !Auth::user()->isAdmin())) {
            throw new \Exception('Unauthorized to view users from this company.');
        }
        
        $users = $this->userRepository->getByCompany($companyId);
        return $users->map(fn($user) => UserData::from($user))->toArray();
    }
    
    /**
     * Get user by ID
     */
    public function getUserById(int $id): UserData
    {
        $user = $this->userRepository->findById($id);
        
        if (!$user) {
            throw new \Exception('User not found.');
        }
        
        // Check permissions
        if (!Auth::user()->isAdmin() && Auth::user()->company_id !== $user->company_id) {
            throw new \Exception('Unauthorized to view this user.');
        }
        
        return UserData::from($user);
    }
    
    /**
     * Create new user
     */
    public function createUser(CreateUserData $data): UserData
    {
        // Only admin and managers can create users
        if (!Auth::user()->canManageUsers()) {
            throw new \Exception('Unauthorized to create users.');
        }
        
        // Managers can only create users in their own company
        if (Auth::user()->isManager() && $data->company_id !== Auth::user()->company_id) {
            throw new \Exception('You can only create users in your own company.');
        }
        
        // Managers cannot create admins
        if (Auth::user()->isManager() && $data->role === 'admin') {
            throw new \Exception('Managers cannot create admin users.');
        }
        
        $user = $this->userRepository->create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => Hash::make($data->password),
            'company_id' => $data->company_id,
            'role' => $data->role,
            'is_active' => $data->is_active,
        ]);
        
        return UserData::from($user);
    }
    
    /**
     * Update user
     */
    public function updateUser(int $id, UpdateUserData $data): UserData
    {
        $user = $this->userRepository->findById($id);
        
        if (!$user) {
            throw new \Exception('User not found.');
        }
        
        // Check permissions
        if (!Auth::user()->canManageUsers() || (Auth::user()->isManager() && $user->company_id !== Auth::user()->company_id)) {
            throw new \Exception('Unauthorized to update this user.');
        }
        
        // Managers cannot change roles to admin
        if (Auth::user()->isManager() && $data->role === 'admin') {
            throw new \Exception('Managers cannot assign admin role.');
        }
        
        // Prepare update data
        $updateData = array_filter([
            'name' => $data->name,
            'email' => $data->email,
            'company_id' => $data->company_id,
            'role' => $data->role,
            'is_active' => $data->is_active,
        ], fn($value) => $value !== null);
        
        // Hash password if provided
        if ($data->password) {
            $updateData['password'] = Hash::make($data->password);
        }
        
        $user = $this->userRepository->update($user, $updateData);
        
        return UserData::from($user);
    }
    
    /**
     * Delete user
     */
    public function deleteUser(int $id): bool
    {
        $user = $this->userRepository->findById($id);
        
        if (!$user) {
            throw new \Exception('User not found.');
        }
        
        // Cannot delete yourself
        if ($user->id === Auth::id()) {
            throw new \Exception('You cannot delete your own account.');
        }
        
        // Check permissions
        if (!Auth::user()->canManageUsers() || (Auth::user()->isManager() && $user->company_id !== Auth::user()->company_id)) {
            throw new \Exception('Unauthorized to delete this user.');
        }
        
        return $this->userRepository->delete($user);
    }
    
    /**
     * Get active users
     */
    public function getActiveUsers(): array
    {
        $users = $this->userRepository->getActiveUsers();
        return $users->map(fn($user) => UserData::from($user))->toArray();
    }
    
    /**
     * Get users by role
     */
    public function getUsersByRole(string $role): array
    {
        if (!Auth::user()->canManageUsers()) {
            throw new \Exception('Unauthorized.');
        }
        
        $users = $this->userRepository->getByRole($role);
        return $users->map(fn($user) => UserData::from($user))->toArray();
    }
}
