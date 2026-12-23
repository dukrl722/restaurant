<?php

namespace App\Models;

use App\Enums\CreditRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'amount_cents', 'status', 'reason', 'decided_by', 'decided_at'])]
class CreditRequest extends Model
{
    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'status' => CreditRequestStatus::class, 'decided_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', CreditRequestStatus::Pending);
    }

    /** @return array<string, mixed> */
    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount_cents,
            'status' => $this->status,
            'statusLabel' => $this->status->label(),
            'reason' => $this->reason,
            'date' => $this->created_at->format('d/m/Y, H:i'),
        ];
    }
}
