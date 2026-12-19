<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AllocationPlan extends Model
{
    protected $fillable = [
        'campaign_id',
        'code',
        'total_suggested_cost',
        'trace_events_json',
        'status',
        'engine_mode',
    ];

    protected function casts(): array
    {
        return [
            'total_suggested_cost' => 'integer',
            'trace_events_json' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(AllocationItem::class, 'plan_id');
    }
}
