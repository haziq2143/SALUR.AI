<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransparencyReport extends Model
{
    protected $fillable = [
        'campaign_id',
        'version_no',
        'narrative_md',
        'snapshot_json',
        'snapshot_hash',
        'status',
        'approved_by',
        'published_at',
        'supersedes_report_id',
    ];

    protected function casts(): array
    {
        return [
            'version_no' => 'integer',
            'snapshot_json' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_report_id');
    }
}
