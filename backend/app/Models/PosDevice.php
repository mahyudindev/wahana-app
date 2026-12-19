<?php

namespace App\Models;

use App\Enums\DeviceStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PosDevice extends Model
{
    use HasUuids;

    protected $fillable = [
        'device_code',
        'name',
        'model',
        'branch_location',
        'pairing_code_hash',
        'device_token_hash',
        'status',
        'app_version',
        'last_seen_at',
        'paired_at',
        'revoked_at',
        'created_by',
    ];

    protected $hidden = [
        'pairing_code_hash',
        'device_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => DeviceStatus::class,
            'last_seen_at' => 'datetime',
            'paired_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class, 'pos_device_id');
    }
}
