<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    protected $fillable = [
        'demo_session_id',
        'title',
        'location',
        'status',
        'cash_balance',
        'reserved_cash',
        'cash_revision',
        'critical_threshold',
        'surplus_threshold',
        'is_demo',
        'last_active_at',
    ];

    protected function casts(): array
    {
        return [
            'cash_balance' => 'integer',
            'reserved_cash' => 'integer',
            'cash_revision' => 'integer',
            'critical_threshold' => 'float',
            'surplus_threshold' => 'float',
            'is_demo' => 'boolean',
            'last_active_at' => 'datetime',
        ];
    }

    public function getAvailableCashAttribute(): int
    {
        return max(0, $this->cash_balance - $this->reserved_cash);
    }

    public function catalogItems(): HasMany
    {
        return $this->hasMany(CatalogItem::class);
    }

    public function poskos(): HasMany
    {
        return $this->hasMany(Posko::class);
    }

    public function donationEntries(): HasMany
    {
        return $this->hasMany(DonationEntry::class);
    }

    public function allocationPlans(): HasMany
    {
        return $this->hasMany(AllocationPlan::class);
    }

    public function transparencyReports(): HasMany
    {
        return $this->hasMany(TransparencyReport::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
