<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasUuids;

    protected $fillable = [
        'shift_number',
        'cashier_user_id',
        'pos_device_id',
        'status',
        'opening_cash',
        'expected_cash',
        'actual_cash',
        'cash_variance',
        'cash_topup_total',
        'noncash_topup_total',
        'card_fee_cash_total',
        'card_fee_noncash_total',
        'opened_at',
        'closed_at',
        'closed_by_user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShiftStatus::class,
            'opening_cash' => 'integer',
            'expected_cash' => 'integer',
            'actual_cash' => 'integer',
            'cash_variance' => 'integer',
            'cash_topup_total' => 'integer',
            'noncash_topup_total' => 'integer',
            'card_fee_cash_total' => 'integer',
            'card_fee_noncash_total' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_user_id');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }

    public function posDevice(): BelongsTo
    {
        return $this->belongsTo(PosDevice::class, 'pos_device_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'shift_id')->orderByDesc('transacted_at');
    }

    public function computedExpectedCash(): int
    {
        return $this->opening_cash + $this->cash_topup_total + $this->card_fee_cash_total;
    }
}
