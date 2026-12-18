<?php

namespace App\Http\Controllers\Auth;

use App\Auth\GlobalUserProvider;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password as PasswordRule;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $validated,
            function ($user) use ($validated) {
                $hash = Hash::make($validated['password']);

                if (config('auth.global_accounts')) {
                    $updated = GlobalUserProvider::accounts()
                        ->where('center_user_id', $user->id)
                        ->where('email', mb_strtolower($validated['email']))
                        ->where('active', true)
                        ->whereNotNull('center_role')
                        ->update(['password_hash' => $hash]);

                    if (! $updated) {
                        throw ValidationException::withMessages(['email' => __(Password::INVALID_USER)]);
                    }

                    return;
                }

                $user->forceFill(['password' => $hash])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => __($status)]);
        }

        return redirect()->route('auth.login')->with('status', __($status));
    }
}
