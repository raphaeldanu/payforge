<?php

namespace Database\Seeders;

use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MerchantSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $email = config('app.merchant_email');
        $password = config('app.merchant_password');

        if (blank($email) || blank($password)) {
            $this->command?->warn(
                'MerchantSeeder skipped: set MERCHANT_EMAIL and MERCHANT_PASSWORD to bootstrap a merchant user.'
            );

            return;
        }

        $currency = Currency::query()->where('code', 'USD')->first();

        if (! $currency) {
            $this->command?->warn(
                'MerchantSeeder skipped: run CurrencySeeder to create the USD currency.'
            );

            return;
        }

        $existingUser = User::query()->where('email', $email)->first();

        if ($existingUser && $existingUser->account_type !== UserAccountType::MERCHANT) {
            $this->command?->warn(
                'MerchantSeeder skipped: a non-merchant user already uses MERCHANT_EMAIL.'
            );

            return;
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'PayForge Demo Merchant',
                'password' => Hash::make($password),
                'account_type' => UserAccountType::MERCHANT,
            ],
        );

        $user->forceFill(['is_admin' => false])->save();

        MerchantDetail::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'business_name' => 'PayForge Demo Store',
                'legal_name' => 'PayForge Demo Store LLC',
                'email' => $email,
                'phone' => '+1-555-0100',
                'website' => 'https://demo.payforge.test',
                'country_code' => 'US',
                'currency_id' => $currency->id,
                'status' => MerchantStatus::ACTIVE,
                'notes' => 'Seeded demo merchant for local development.',
            ],
        );
    }
}
