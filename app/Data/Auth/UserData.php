<?php

namespace App\Data\Auth;

use App\Models\User;
use Carbon\Carbon;
use Spatie\LaravelData\Data;

class UserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?int $company_id,
        public string $role,
        public bool $is_active,
        public ?Carbon $email_verified_at,
        public Carbon $created_at,
        public Carbon $updated_at,
        public ?array $roles = null,
        public ?array $permissions = null,
        public ?array $company = null,
    ) {}

    public static function fromModel(User $user): self
    {
        // Get roles with their permissions
        $roles = $user->relationLoaded('roles') 
            ? $user->roles->map(fn($role) => [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
            ])->toArray()
            : null;

        // Get all unique permissions from all roles
        $permissions = $user->relationLoaded('roles')
            ? $user->getAllPermissions()->map(fn($permission) => [
                'id' => $permission->id,
                'name' => $permission->name,
                'slug' => $permission->slug,
                'group' => $permission->group,
            ])->unique('id')->values()->toArray()
            : null;

        // Get company info
        $company = $user->relationLoaded('company') && $user->company
            ? [
                'id' => $user->company->id,
                'name' => $user->company->name,
                'slug' => $user->company->slug,
            ]
            : null;

        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            company_id: $user->company_id,
            role: $user->role,
            is_active: $user->is_active,
            email_verified_at: $user->email_verified_at,
            created_at: $user->created_at,
            updated_at: $user->updated_at,
            roles: $roles,
            permissions: $permissions,
            company: $company,
        );
    }
}