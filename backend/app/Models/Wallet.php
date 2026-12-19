<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasUuids;

    protected $fillable = [
        'member_id',
        'currency',
        'balance',
        'last_sequence_no',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'last_sequence_no' => 'integer',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(WalletLedger::class, 'wallet_id')->orderByDesc('sequence_no');
    }
}
