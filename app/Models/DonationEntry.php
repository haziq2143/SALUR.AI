<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DonationEntry extends Model
{
    protected $fillable = [
        'campaign_id',
        'posko_id',
        'donor_name',
        'type',
        'catalog_item_id',
        'qty_or_amount',
        'actual_received_qty',
        'damaged_on_arrival_qty',
        'physical_checked',
        'status',
        'source_text',
        'received_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'qty_or_amount' => 'integer',
            'actual_received_qty' => 'integer',
            'damaged_on_arrival_qty' => 'integer',
            'physical_checked' => 'boolean',
            'received_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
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
