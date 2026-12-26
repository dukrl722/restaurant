<?php

declare(strict_types = 1);

namespace App\Models;

use App\Enums\CustomerCategory;
use App\Enums\Role;
use App\Notifications\ResetPassword;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use SensitiveParameter;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property Role $role
 * @property CustomerCategory $category
 * @property string|null $registration
 * @property bool $active
 * @property int $balance_cents
 * @property string|null $remember_token
 * @property bool $low_balance_alert
 * @property bool $deadline_reminder
 * @property Carbon|null $low_balance_notified_at
 * @property string|null $locale
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Reservation> $reservations
 * @property-read Collection<int, BalanceEntry> $balanceEntries
 */
#[Fillable(['name', 'email', 'password', 'category', 'registration'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    #[\Override]
    protected $attributes = ['role' => 'customer', 'category' => 'student', 'active' => true, 'balance_cents' => 0, 'low_balance_alert' => true, 'deadline_reminder' => false];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at'       => 'datetime',
            'password'                => 'hashed',
            'role'                    => Role::class,
            'category'                => CustomerCategory::class,
            'active'                  => 'boolean',
            'balance_cents'           => 'integer',
            'low_balance_alert'       => 'boolean',
            'deadline_reminder'       => 'boolean',
            'low_balance_notified_at' => 'datetime',
        ];
    }

    /** @return HasMany<Reservation, $this> */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /** @return HasMany<BalanceEntry, $this> */
    public function balanceEntries(): HasMany
    {
        return $this->hasMany(BalanceEntry::class);
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }

    public function entryCode(): string
    {
        return $this->registration ?? "#{$this->id}";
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
