<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WahanaCategory extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'slug',
        'display_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function wahana(): HasMany
    {
        return $this->hasMany(Wahana::class, 'category_id')->orderBy('display_order');
    }
}
