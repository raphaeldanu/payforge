<?php

namespace App\Console\Commands;

use App\Enums\ApiCredentialStatus;
use App\Models\MerchantApiCredentials;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('credentials:expire')]
#[Description('Expire Merchant API Credentials pas their expiration time')]
class ExpireMerchantApicredentials extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $expiredCount = MerchantApiCredentials::query()
            ->where('status', ApiCredentialStatus::ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update([
                'status' => ApiCredentialStatus::EXPIRED,
                'updated_at' => now(),
            ]);

        $this->info("Expired {$expiredCount} API credential(s).");

        return self::SUCCESS;
    }
}
