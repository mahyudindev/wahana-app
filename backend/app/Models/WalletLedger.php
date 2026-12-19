<?php

namespace App\Models;

use App\Enums\LedgerEntryType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletLedger extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $table = 'wallet_ledger';

    protected $fillable = [
        'wallet_id',
        'member_id',
        'transaction_id',
        'shift_id',
        'pos_device_id',
        'actor_user_id',
        'entry_type',
        'signed_amount',
        'balance_before',
        'balance_after',
        'sequence_no',
        'notes',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'entry_type' => LedgerEntryType::class,
            'signed_amount' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'sequence_no' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'transaction_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function posDevice(): BelongsTo
    {
        return $this->belongsTo(PosDevice::class, 'pos_device_id');
    }
}
