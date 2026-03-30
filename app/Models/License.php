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
        'domain_lock', 'ip_lock', 'hwid_lock', 'is_active', 'expires_at', 'last_cooldown_at',
        'mismatch_count'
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
     * PHP 8.4 Property Hook Simulation
     * @property string $license_key { get => GSMS-...; set => GSMS-...; }
     */
    public function setLicenseKeyAttribute($value)
    {
        $this->attributes['license_key'] = str_starts_with($value, 'LIC-')
            ? str_replace('LIC-', 'GSMS-', $value)
            : $value;
    }

    public function getLicenseKeyAttribute($value)
    {
        return str_replace('GSMS-', 'LIC-', $value);
    }

    public function incrementMismatch(): void
    {
        $this->increment('mismatch_count');
        if ($this->mismatch_count >= 3) {
            $this->update(['is_active' => false]);
        }
    }
}
