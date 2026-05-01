<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'user_id', 'license_key', 'api_secret',
        'domain_lock', 'ip_lock', 'is_active', 'expires_at', 'last_cooldown_at'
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
     * PHP 8.4 Property Hook Simulation (Emulated for PHP 8.3 Environment)
     * Real PHP 8.4 syntax would be:
     * public string $license_key { get => 'GSMS-' . str_replace('LIC-', '', $value); }
     */
    public function getLicenseKeyAttribute($value): string
    {
        if (str_starts_with($value, 'LIC-')) {
            return str_replace('LIC-', 'GSMS-', $value);
        }
        return $value;
    }

    /**
     * PHP 8.4 Property Hook Simulation (Emulated for PHP 8.3 Environment)
     * Real PHP 8.4 syntax would be:
     * public string $api_secret { get => 'SEC-' . substr($value, 4, 8) . '****'; }
     */
    public function getApiSecretAttribute($value): string
    {
        return 'SEC-' . substr($value, 4, 8) . '****';
    }

    public function getRawLicenseKeyAttribute(): string
    {
        return $this->getAttributes()['license_key'];
    }

    public function getRawApiSecretAttribute(): string
    {
        return $this->getAttributes()['api_secret'];
    }
}
