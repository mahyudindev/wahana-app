<?php

namespace App\Models;

use App\Enums\CardStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberCard extends Model
{
    use HasUuids;

    protected $fillable = [
        'uid',
        'member_id',
        'status',
        'issued_at',
        'blocked_at',
        'blocked_reason',
        'replaced_by_card_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => CardStatus::class,
            'issued_at' => 'datetime',
            'blocked_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
