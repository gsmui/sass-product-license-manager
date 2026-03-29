<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $fillable = [
        'product_id', 'user_id', 'license_key', 'api_secret',
        'domain_lock', 'ip_lock', 'hwid_lock', 'is_active',
        'status', 'mismatch_count', 'expires_at', 'last_cooldown_at'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'mismatch_count' => 'integer',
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

    public function securityIncidents(): HasMany
    {
        return $this->hasMany(SecurityIncident::class);
    }

    /**
     * PHP 8.4 Property Hook Emulation: License Key
     * public string $license_key {
     *     get => str_replace('LIC-', 'GSMS-', $this->license_key);
     * }
     */
    public function getLicenseKeyAttribute($value): string
    {
        return str_replace('LIC-', 'GSMS-', $value);
    }

    /**
     * PHP 8.4 Property Hook Emulation: Status
     * public string $status {
     *     set => strtolower($value);
     * }
     */
    public function setStatusAttribute($value): void
    {
        $this->attributes['status'] = strtolower($value);
    }
}
