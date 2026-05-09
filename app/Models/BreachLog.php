<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BreachLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'license_id', 'attempted_ip',
        'attempted_domain', 'attempted_hwid', 'geo_data', 'headers'
    ];

    protected $casts = [
        'geo_data' => 'json',
        'headers' => 'json',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
