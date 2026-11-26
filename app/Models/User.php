<?php

namespace App\Models;

use App\Enums\Role;
use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property Role $role
 * @property int|null $device_limit
 * @property Carbon|null $devices_replaced_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    /**
     * Every new account is a reader, as the column says — here too, so a user just created
     * carries its role before it is read back.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => Role::READER->value,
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
            'role' => Role::class,
            'device_limit' => 'integer',
            'devices_replaced_at' => 'datetime',
        ];
    }

    /** Where a sign-in lands: a reader in their guides, the owner in the editor. */
    public function homeAfterSignIn(): string
    {
        return $this->role === Role::READER
            ? route('reader.home', absolute: false)
            : route('editor.home', absolute: false);
    }

    /** @return HasMany<UserAuthProvider, $this> */
    public function authProviders(): HasMany
    {
        return $this->hasMany(UserAuthProvider::class);
    }

    /** Queued, so a mail-server failure cannot break registration — see `QueuedVerifyEmail`. */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify((new QueuedVerifyEmail)->locale(app()->getLocale()));
    }

    /** Queued, so a mail-server failure cannot break "forgot password". */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify((new QueuedResetPassword($token))->locale(app()->getLocale()));
    }
}
