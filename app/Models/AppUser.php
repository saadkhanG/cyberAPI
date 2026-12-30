<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class AppUser extends Authenticatable
{
    use HasApiTokens;

    protected $fillable = [
        'firebase_uid',
        'name',
        'email',
        'phone',
        'avatar_url',
        'provider',
        'last_login_at',
    ];

    protected function casts(): array
    {
        return ['last_login_at' => 'datetime'];
    }
}
