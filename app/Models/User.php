<?php

namespace App\Models;

use App\Notifications\QueuedResetPassword;
use App\Notifications\QueuedVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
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
 * @property Carbon|null $approved_at
 * @property string $password
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'email_verified_at', 'approved_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'approved_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Their place on Arcadia: the role, and the account's own device limit.
     *
     * @return HasOne<Membership, $this>
     */
    public function membership(): HasOne
    {
        return $this->hasOne(Membership::class);
    }

    /** Their role on Arcadia — their membership's — or null when they have none. */
    public function membershipRole(): ?Role
    {
        return $this->membership()->first()?->role;
    }

    /**
     * Whether Arcadia lets them in: the owner, approved, so the floor the editor's routes sit
     * behind can never bounce a user this admitted; and a reader, who is never approved — the
     * membership is their admission. Approval is the owner's alone.
     */
    public function isAdmitted(): bool
    {
        return match ($this->membershipRole()?->alias) {
            'admin' => $this->approved_at !== null,
            'reader' => true,
            default => false,
        };
    }

    /**
     * An account registered here is a reader of Arcadia: anyone may hold one (2026-10-15), and it
     * reads no guide until one is assigned to its email — and it is verified. Never approved.
     */
    public function joinAsReader(): void
    {
        $this->membership()->firstOrCreate(
            [],
            ['role_id' => Role::where('alias_number', Role::ALIAS_READER)->orderBy('id')->firstOrFail()->id],
        );
    }

    /** Where a sign-in lands: a reader in their guides, anyone else in the editor — which refuses whoever is not the owner. */
    public function homeAfterSignIn(): string
    {
        return $this->membershipRole()?->alias === 'reader'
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
