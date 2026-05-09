<?php

namespace App\Jobs;

use App\Models\License;
use App\Services\FraudService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReportBreachJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected ?License $license,
        protected string $ip,
        protected string $domain,
        protected array $headers = [],
        protected ?string $hwid = null
    ) {}

    /**
     * Execute the job.
     */
    public function handle(FraudService $fraudService): void
    {
        $fraudService->processBreachReport($this->license, $this->ip, $this->domain, $this->headers, $this->hwid);
    }
}
