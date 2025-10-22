<?php

namespace App\Data\Auth;

use App\Models\User;
use Spatie\LaravelData\Data;

class AuthResponseData extends Data
{
    public function __construct(
        public UserData $user,
        public string $token,
        public string $token_type = 'Bearer',
    ) {}

    public static function fromUser(User $user, string $token): self
    {
        return new self(
            user: UserData::fromModel($user),
            token: $token
        );
    }
}