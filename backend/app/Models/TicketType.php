<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TicketType extends Model
{
    use HasUuids;

    protected $table = 'ticket_types';

    protected $fillable = [
        'code',
        'name',
        'description',
        'price',
        'weekend_price',
        'duration_minutes',
        'guests_per_unit',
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
            'guests_per_unit' => 'integer',
            'display_order' => 'integer',
        ];
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(TransactionItem::class, 'ticket_type_id');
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
