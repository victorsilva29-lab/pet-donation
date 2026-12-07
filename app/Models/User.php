<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'user', 'is_active' => true];

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    public function setEmailAttribute(string $email): void
    {
        $this->attributes['email'] = mb_strtolower(trim($email));
    }

    public function maskedEmail(): string
    {
        [$localPart, $domain] = array_pad(explode('@', (string) $this->email, 2), 2, '');
        $visibleLength = min(3, max(0, mb_strlen($localPart) - 1));

        return mb_substr($localPart, 0, $visibleLength).'••••••'.($domain !== '' ? '@'.$domain : '');
    }

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function adoptions()
    {
        return $this->hasMany(Adoption::class);
    }
}
