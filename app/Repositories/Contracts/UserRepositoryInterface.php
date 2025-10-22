<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface UserRepositoryInterface
{
    public function findByEmail(string $email): ?User;
    
    public function create(array $data): User;
    
    public function findById(int $id): ?User;
    
    public function update(User $user, array $data): User;
    
    public function delete(User $user): bool;
    
    public function getAll(): Collection;
    
    public function getByCompany(int $companyId): Collection;
    
    public function getActiveUsers(): Collection;
    
    public function getByRole(string $role): Collection;
}