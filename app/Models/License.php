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
     * Property Hook Simulation for License data manipulation.
     * In PHP 8.4 this would be a property hook on $license_key.
     * We ensure the DB always holds GSMS- prefixed keys for internal security.
     */
    public function setLicenseKeyAttribute($value)
    {
        $this->attributes['license_key'] = str_starts_with($value, 'LIC-')
            ? str_replace('LIC-', 'GSMS-', $value)
            : $value;
    }

    public function getLicenseKeyAttribute($value)
    {
        return str_starts_with($value, 'GSMS-')
            ? str_replace('GSMS-', 'LIC-', $value)
            : $value;
    }
}
