<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogItem extends Model
{
    protected $fillable = [
        'campaign_id',
        'name',
        'category',
        'base_unit',
        'is_essential',
        'default_est_price',
        'aliases_json',
    ];

    protected function casts(): array
    {
        return [
            'is_essential' => 'boolean',
            'default_est_price' => 'integer',
            'aliases_json' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }
}
