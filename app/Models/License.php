<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class License extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'user_id', 'license_key', 'api_secret',
        'domain_lock', 'ip_lock', 'hwid_lock', 'is_active', 'mismatch_count',
        'expires_at', 'last_cooldown_at'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'last_cooldown_at' => 'datetime',
        'mismatch_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function breachLogs(): HasMany
    {
        return $this->hasMany(BreachLog::class);
    }

    /**
     * PHP 8.4 Property Hook Simulation: formatted_key
     * Returns the license key with a GSMS- prefix instead of LIC-
     */
    public function getFormattedKeyAttribute(): string
    {
        return str_replace('LIC-', 'GSMS-', $this->license_key);
    }

    /**
     * PHP 8.4 Property Hook Simulation: integrity_status
     * Returns a string representation of the license integrity based on mismatch count.
     */
    public function getIntegrityStatusAttribute(): string
    {
        if (!$this->is_active) return 'TERMINATED';
        if ($this->mismatch_count === 0) return 'SECURE';
        if ($this->mismatch_count === 1) return 'WARNING_STRIKE_1';
        if ($this->mismatch_count === 2) return 'CRITICAL_STRIKE_2';
        return 'SUSPENDED';
    }
}
