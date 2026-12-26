<?php

declare(strict_types = 1);

namespace App\Models;

use App\Enums\CreditRequestStatus;
use App\Support\DateLabel;
use Database\Factories\CreditRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $amount_cents
 * @property CreditRequestStatus $status
 * @property string|null $reason
 * @property int|null $decided_by
 * @property Carbon|null $decided_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read User|null $decider
 */
#[Fillable(['user_id', 'amount_cents', 'status', 'reason', 'decided_by', 'decided_at'])]
class CreditRequest extends Model
{
    /** @use HasFactory<CreditRequestFactory> */
    use HasFactory;

    #[\Override]
    protected $attributes = ['status' => 'pending'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'status' => CreditRequestStatus::class, 'decided_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    /** @param  Builder<CreditRequest>  $query */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where('status', CreditRequestStatus::Pending);
    }

    /** @return array<string, mixed> */
    public function toRow(): array
    {
        return [
            'id'          => $this->id,
            'amount'      => $this->amount_cents,
            'status'      => $this->status,
            'statusLabel' => $this->status->label(),
            'reason'      => $this->reason,
            'date'        => DateLabel::format($this->created_at, 'date_time'),
        ];
    }
}
