<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'product_id', 'user_id', 'license_key', 'api_secret',
        'domain_lock', 'ip_lock', 'hwid_lock', 'is_active', 'expires_at', 'last_cooldown_at'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'last_cooldown_at' => 'datetime',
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
     * Simulation of PHP 8.4 Property Hooks.
     * Original 8.4 syntax:
     * public string $formatted_key { get => str_replace('LIC-', 'GSMS-', $this->license_key); }
     */
    public function getFormattedKeyAttribute(): string
    {
        return str_replace('LIC-', 'GSMS-', $this->license_key);
    }

    /**
     * Simulation of PHP 8.4 Property Hooks for status manipulation.
     * Original 8.4 syntax:
     * public bool $is_active {
     *     set => $this->attributes['is_active'] = $value ? true : false;
     * }
     */
    public function setIsActiveAttribute($value): void
    {
        $this->attributes['is_active'] = (bool) $value;
    }

    /**
     * Simulation of PHP 8.4 Asymmetric Visibility.
     * Original 8.4 syntax:
     * public private(set) string $api_secret;
     */
    public function setApiSecretAttribute($value): void
    {
        // Encapsulate setting logic to simulate private(set) behavior
        // if necessary, throw exceptions if set from unauthorized context.
        $this->attributes['api_secret'] = $value;
    }
}
