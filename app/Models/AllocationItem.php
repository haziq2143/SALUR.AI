<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AllocationItem extends Model
{
    protected $fillable = [
        'plan_id',
        'target_posko_id',
        'catalog_item_id',
        'allocation_type',
        'source_posko_id',
        'suggested_qty',
        'approved_qty',
        'executed_qty',
        'est_unit_price_snapshot',
        'approved_unit_price',
        'suggested_cost',
        'reserved_cost',
        'actual_cost',
        'is_partial',
        'is_modified',
        'rationale',
        'decision',
        'decision_note',
        'handover_token',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'suggested_qty' => 'integer',
            'approved_qty' => 'integer',
            'executed_qty' => 'integer',
            'est_unit_price_snapshot' => 'integer',
            'approved_unit_price' => 'integer',
            'suggested_cost' => 'integer',
            'reserved_cost' => 'integer',
            'actual_cost' => 'integer',
            'is_partial' => 'boolean',
            'is_modified' => 'boolean',
            'executed_at' => 'datetime',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AllocationPlan::class, 'plan_id');
    }

    public function targetPosko(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'target_posko_id');
    }

    public function sourcePosko(): BelongsTo
    {
        return $this->belongsTo(Posko::class, 'source_posko_id');
    }

    public function catalogItem(): BelongsTo
    {
        return $this->belongsTo(CatalogItem::class);
    }

    public function isActionable(): bool
    {
        return in_array($this->allocation_type, ['REDISTRIBUTION', 'CASH_PURCHASE'], true);
    }
}
