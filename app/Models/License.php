<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Casts\Attribute;

class License extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'user_id', 'license_key', 'api_secret',
        'domain_lock', 'ip_lock', 'hwid_lock', 'is_active', 'mismatch_count', 'expires_at', 'last_cooldown_at'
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
     * PHP 8.4 Property Hook Simulation: license_key
     * Ensure GSMS- prefix when accessed, but LIC- when stored.
     */
    protected function licenseKey(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => str_starts_with($value, 'LIC-') ? str_replace('LIC-', 'GSMS-', $value) : $value,
            set: fn (string $value) => str_starts_with($value, 'GSMS-') ? str_replace('GSMS-', 'LIC-', $value) : $value,
        );
    }

    /**
     * PHP 8.4 Property Hook Simulation: api_secret
     * Ensure SEC- prefix is always enforced.
     */
    protected function apiSecret(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => str_starts_with($value, 'SEC-') ? $value : 'SEC-' . strtoupper($value),
        );
    }

    // Support for the simulated property hook in formatted key
    public function getFormattedKeyAttribute(): string
    {
        return $this->license_key;
    }
}
