<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GlobalRegistration
{
    public function register(array $attributes): User
    {
        $attributes['email'] = mb_strtolower(trim($attributes['email']));

        try {
            return DB::connection('jomoto_global')->transaction(function () use ($attributes) {
                $id = GlobalUserProvider::accounts()->insertGetId([
                    'name' => $attributes['name'],
                    'email' => $attributes['email'],
                    'password_hash' => $attributes['password'],
                    'center_role' => 'customer',
                ]);

                return DB::transaction(function () use ($attributes, $id) {
                    $user = User::create($attributes);
                    GlobalUserProvider::accounts()->where('id', $id)->update(['center_user_id' => $user->id]);
                    $user->globalPasswordHash = $attributes['password'];

                    return $user;
                });
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Email sudah terdaftar.']);
        }
    }
}
