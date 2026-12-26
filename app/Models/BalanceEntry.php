<?php

declare(strict_types = 1);

namespace App\Models;

use App\Enums\EntryType;
use App\Enums\PaymentMethod;
use App\Support\DateLabel;
use Database\Factories\BalanceEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $reservation_id
 * @property int|null $created_by
 * @property EntryType $type
 * @property PaymentMethod|null $payment_method
 * @property int $amount_cents
 * @property int $balance_after_cents
 * @property string $title
 * @property string|null $detail
 * @property Carbon $created_at
 * @property-read User $user
 * @property-read User|null $author
 */
#[Fillable(['user_id', 'reservation_id', 'created_by', 'type', 'payment_method', 'amount_cents', 'balance_after_cents', 'title', 'detail'])]
class BalanceEntry extends Model
{
    /** @use HasFactory<BalanceEntryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['type' => EntryType::class, 'payment_method' => PaymentMethod::class, 'amount_cents' => 'integer', 'balance_after_cents' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return array<string, mixed> */
    public function toRow(): array
    {
        return [
            'id'      => $this->id,
            'date'    => DateLabel::format($this->created_at, 'date_time'),
            'type'    => $this->type->label(),
            'title'   => __($this->title),
            'detail'  => $this->detail,
            'payment' => $this->payment_method?->label(),
            'amount'  => $this->amount_cents,
            'balance' => $this->balance_after_cents,
        ];
    }
}
