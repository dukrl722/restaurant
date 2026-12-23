<?php

namespace App\Models;

use App\Enums\EntryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Extrato: uma linha por movimento, nunca alterada nem apagada. */
#[Fillable(['user_id', 'reservation_id', 'created_by', 'type', 'amount_cents', 'balance_after_cents', 'title', 'detail'])]
class BalanceEntry extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['type' => EntryType::class, 'amount_cents' => 'integer', 'balance_after_cents' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Quem da administração lançou; vazio quando foi o próprio cliente ou o sistema. */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return array<string, mixed> */
    public function toRow(): array
    {
        return [
            'id' => $this->id,
            'date' => $this->created_at->format('d/m/Y, H:i'),
            'type' => $this->type->label(),
            'title' => $this->title,
            'detail' => $this->detail,
            'amount' => $this->amount_cents,
            'balance' => $this->balance_after_cents,
        ];
    }
}
