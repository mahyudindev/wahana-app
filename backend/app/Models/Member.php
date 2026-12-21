<?php

namespace App\Models;

use App\Enums\MemberStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Member extends Model
{
    use HasUuids;

    protected $fillable = [
        'member_code',
        'full_name',
        'phone_number',
        'date_of_birth',
        'gender',
        'status',
        'notes',
        'loyalty_stamp_count',
        'loyalty_free_tickets',
        'anonymized_at',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => MemberStatus::class,
            'date_of_birth' => 'date',
            'loyalty_stamp_count' => 'integer',
            'loyalty_free_tickets' => 'integer',
            'anonymized_at' => 'datetime',
        ];
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'member_id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(MemberCard::class, 'member_id')->orderByDesc('issued_at');
    }

    public function activeCard(): HasOne
    {
        return $this->hasOne(MemberCard::class, 'member_id')->where('status', 'active');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'member_id')->orderByDesc('transacted_at');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
