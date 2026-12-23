<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use App\Notifications\ResetPassword;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** Perfil, acesso e saldo ficam fora do Fillable para nunca virem de um formulário. */
    protected $attributes = ['role' => 'customer', 'active' => true, 'balance_cents' => 0, 'low_balance_alert' => true, 'deadline_reminder' => false];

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
            'active' => 'boolean',
            'balance_cents' => 'integer',
            'low_balance_alert' => 'boolean',
            'deadline_reminder' => 'boolean',
            'low_balance_notified_at' => 'datetime',
        ];
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function balanceEntries(): HasMany
    {
        return $this->hasMany(BalanceEntry::class);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }

    public function isCustomer(): bool
    {
        return $this->role === Role::Customer;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }
}
