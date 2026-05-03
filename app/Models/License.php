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
        'domain_lock', 'ip_lock', 'mismatch_count', 'hwid_lock',
        'is_active', 'expires_at', 'last_cooldown_at'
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
     * Emulated PHP 8.4 Property Hook for license_key.
     * When getting the license_key, it ensures it has the GSMS- prefix if it was stored as LIC-.
     * This is for internal database consistency while maintaining the public LIC- format.
     */
    public function getLicenseKeyAttribute($value): string
    {
        return str_starts_with($value, 'LIC-') ? str_replace('LIC-', 'GSMS-', $value) : $value;
    }

    /**
     * Emulated PHP 8.4 Property Hook for license_key.
     * When setting the license_key, it ensures it is stored with the GSMS- prefix.
     */
    public function setLicenseKeyAttribute($value): void
    {
        $this->attributes['license_key'] = str_starts_with($value, 'LIC-') ? str_replace('LIC-', 'GSMS-', $value) : $value;
    }

    /**
     * Helper to get the public display version of the license key.
     */
    public function getPublicLicenseKeyAttribute(): string
    {
        return str_replace('GSMS-', 'LIC-', $this->attributes['license_key']);
    }
}
