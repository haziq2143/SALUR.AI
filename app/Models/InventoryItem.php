<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryItem extends Model
{
    protected $fillable = [
        'posko_id',
        'catalog_item_id',
        'target_qty',
        'verified_qty',
        'damaged_qty',
        'expired_qty',
        'reserved_qty',
        'pending_verify_qty',
        'est_unit_price',
        'item_revision',
        'last_verified_at',
        'last_verified_by',
    ];

    protected function casts(): array
    {
        return [
            'target_qty' => 'integer',
            'verified_qty' => 'integer',
            'damaged_qty' => 'integer',
            'expired_qty' => 'integer',
            'reserved_qty' => 'integer',
            'pending_verify_qty' => 'integer',
            'est_unit_price' => 'integer',
            'item_revision' => 'integer',
            'last_verified_at' => 'datetime',
        ];
    }

    public function posko(): BelongsTo
    {
        return $this->belongsTo(Posko::class);
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }
}
