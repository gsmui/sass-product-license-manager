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

    // Property Hook Simulation for License data manipulation (PHP 8.4 Emulation)
    public function getFormattedKeyAttribute(): string
    {
        return str_replace('LIC-', 'GSMS-', $this->license_key);
    }

    /**
     * PHP 8.4 Native Property Hook Representation:
     *
     * public string $domain_lock {
     *     set => strtolower(preg_replace('/^https?:\/\//', '', rtrim(trim($value), '/')));
     * }
     */
    protected function setDomainLockAttribute($value)
    {
        // Property Hook Emulation: Validation + Formatting
        if ($value) {
            $value = strtolower(trim($value));
            $value = preg_replace('/^https?:\/\//', '', $value);
            $value = rtrim($value, '/');
        }
        $this->attributes['domain_lock'] = $value;
    }

    /**
     * PHP 8.4 Native Property Hook Representation:
     *
     * public string $ip_lock {
     *     set {
     *         if (!filter_var($value, FILTER_VALIDATE_IP)) {
     *             $field = trim($value);
     *         } else {
     *             $field = $value;
     *         }
     *     }
     * }
     */
    protected function setIpLockAttribute($value)
    {
        // Property Hook Emulation: IP Validation
        if ($value && !filter_var($value, FILTER_VALIDATE_IP)) {
            // In a real hook we might throw an exception,
            // here we just ensure it's trimmed.
            $value = trim($value);
        }
        $this->attributes['ip_lock'] = $value;
    }
}
