<?php

namespace App\Support;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class StoreContext
{
    public function user(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 401);

        return $user;
    }

    public function store(): Store
    {
        $store = $this->user()->store;

        abort_if($store === null, 403);

        return $store;
    }

    public function storeId(): string
    {
        return $this->store()->id;
    }
}
