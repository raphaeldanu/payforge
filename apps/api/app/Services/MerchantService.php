<?php

namespace App\Services;

use App\Enums\UserAccountType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class MerchantService
{
    public function query(): Builder
    {
        return User::query()
            ->where('account_type', UserAccountType::MERCHANT)
            ->with('merchantDetail.currency');
    }

    public function findById(int $id): ?User
    {
        return $this->query()
            ->whereKey($id)
            ->first();
    }

    public function findByPublicId(string $publicId): ?User
    {
        return $this->query()
            ->whereHas('merchantDetail', fn ($query) => $query->where('public_id', $publicId))
            ->first();
    }
}
