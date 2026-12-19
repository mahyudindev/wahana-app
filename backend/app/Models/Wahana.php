<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wahana extends Model
{
    use HasUuids;

    protected $table = 'wahana';

    protected $fillable = [
        'category_id',
        'code',
        'name',
        'description',
        'price',
        'weekend_price',
        'duration_minutes',
        'status',
        'display_order',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'weekend_price' => 'integer',
            'duration_minutes' => 'integer',
            'display_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WahanaCategory::class, 'category_id');
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'wahana_id');
    }

    public function effectivePrice(?CarbonInterface $at = null): int
    {
        if ($this->weekend_price === null) {
            return $this->price;
        }

        $localTime = ($at ?? now())->copy()->setTimezone('Asia/Jakarta');

        return $localTime->isWeekend() ? $this->weekend_price : $this->price;
    }
}
