<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Traits\Auditable;
use App\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens, Auditable, HasRoles;

    // Audit configuration
    protected string $auditEntityName = 'Usuario';
    protected string $auditIdentifierAttribute = 'name';
    protected array $auditExclude = ['password', 'remember_token', 'avatar'];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'company_id',
        'role',
        'is_active',
        'phone',
        'avatar',
        'notification_preferences',
        'timezone',
        'language',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notification_preferences' => 'array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get user's vacation requests
     */
    public function vacations()
    {
        return $this->hasMany(Vacation::class);
    }

    // Note: Role checking methods are now provided by HasRoles trait
    // which supports both legacy 'role' column and new roles table

    public function canManageUsers(): bool
    {
        return $this->hasPermission('users.manage') || $this->isAdmin();
    }
}
