<?php

namespace App\Modules\Users\Services;

use App\Contracts\UserServiceInterface;
use App\Models\User;
use App\Modules\Users\Models\Address;
use Illuminate\Support\Facades\Auth;

class UserService implements UserServiceInterface
{
    public function find(int $id): ?User
    {
        return User::find($id);
    }

    public function currentUser(): ?User
    {
        return Auth::user();
    }

    public function getDefaultAddress(int $userId): ?Address
    {
        // Return the address marked as default; if none is marked,
        // fall back to the most recently added address.
        return Address::where('user_id', $userId)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->first();
    }
}
