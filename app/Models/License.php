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
        'domain_lock', 'ip_lock', 'hwid_lock', 'is_active',
        'mismatch_count', 'expires_at', 'last_cooldown_at'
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
     * Property Hook Emulation for License Key.
     * Stores keys with 'GSMS-' prefix in DB but displays as 'LIC-' to users.
     */
    protected function licenseKey(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => str_replace('GSMS-', 'LIC-', $value),
            set: fn (string $value) => str_replace('LIC-', 'GSMS-', $value),
        );
    }

    public function getFormattedKeyAttribute(): string
    {
        return str_replace('LIC-', 'GSMS-', $this->license_key);
    }
}
