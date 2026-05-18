<?php

namespace App\Services;

use App\Models\License;
use App\Jobs\ReportBreachJob;
use Illuminate\Support\Facades\DB;

class FraudService
{
    /**
     * Report a breach and handle license suspension logic.
     */
    public function reportBreach(License $license, string $ip, string $domain, array $headers = [])
    {
        // 3-strike logic for mismatches
        DB::transaction(function () use ($license, $ip, $domain, $headers) {
            $license->increment('mismatch_count');

            // Suspension on 3rd strike
            if ($license->mismatch_count >= 3) {
                $license->update(['is_active' => false]);
            }

            // Dispatch async job for Geo-IP and Telegram alerts
            ReportBreachJob::dispatch($license, $ip, $domain, $headers);
        });
    }
}
