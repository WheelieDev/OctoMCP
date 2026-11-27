<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'octopus_api_key', 'octopus_account_number'])]
#[Hidden(['password', 'remember_token', 'octopus_api_key', 'octopus_account_number'])]
class User extends Authenticatable implements OAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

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
            'octopus_api_key' => 'encrypted',
            'octopus_account_number' => 'encrypted',
        ];
    }

    /**
     * Whoever runs OctoMCP: the oldest account, which is told about sign-ups.
     */
    public static function owner(): ?self
    {
        return self::query()->oldest('id')->first();
    }

    public function hasConnectedOctopus(): bool
    {
        return filled($this->octopus_api_key) && filled($this->octopus_account_number);
    }

    /**
     * Connected to Octopus and chosen at least one meter, so the MCP tools work.
     */
    public function hasFinishedSetup(): bool
    {
        return $this->hasConnectedOctopus() && $this->meters()->exists();
    }

    /**
     * @return HasMany<Meter, $this>
     */
    public function meters(): HasMany
    {
        return $this->hasMany(Meter::class);
    }
}
