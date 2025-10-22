<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class UserRepository implements UserRepositoryInterface
{
    public function findByEmail(string $email): ?User
    {
        return User::with('company')->where('email', $email)->first();
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function findById(int $id): ?User
    {
        return User::with('company')->find($id);
    }
    
    public function update(User $user, array $data): User
    {
        $user->update($data);
        return $user->fresh('company');
    }
    
    public function delete(User $user): bool
    {
        return $user->delete();
    }
    
    public function getAll(): Collection
    {
        return User::with('company')->orderBy('name')->get();
    }
    
    public function getByCompany(int $companyId): Collection
    {
        return User::with('company')
            ->where('company_id', $companyId)
            ->orderBy('name')
            ->get();
    }
    
    public function getActiveUsers(): Collection
    {
        return User::with('company')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
    
    public function getByRole(string $role): Collection
    {
        return User::with('company')
            ->where('role', $role)
            ->orderBy('name')
            ->get();
    }
}