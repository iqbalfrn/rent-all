<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /**
     * @param  array{full_name: string, username: string, email: string, password: string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(fn (): User => User::create([
            'name' => $data['full_name'],
            'full_name' => $data['full_name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'owner',
            'status' => 'active',
        ]));
    }
}