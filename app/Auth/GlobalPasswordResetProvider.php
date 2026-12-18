<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Support\Str;

class GlobalPasswordResetProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        $email = Str::lower(trim((string) ($credentials['email'] ?? '')));
        $account = GlobalUserProvider::accounts()
            ->where('email', $email)
            ->where('active', true)
            ->whereNotNull('center_role')
            ->whereNotNull('center_user_id')
            ->first();

        return $account
            ? $this->retrieveById($account->center_user_id)?->forceFill(['email' => $account->email])
            : null;
    }
}
