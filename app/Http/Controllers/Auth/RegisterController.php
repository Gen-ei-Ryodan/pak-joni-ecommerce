<?php

namespace App\Http\Controllers\Auth;

use App\Auth\GlobalRegistration;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', config('auth.global_accounts') ? 'max:191' : 'max:255'],
            'email' => ['required', 'string', 'email', config('auth.global_accounts') ? 'max:191' : 'max:255', 'unique:users,email'],
            'address_line1' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'string', 'max:16'],
            'phone' => ['required', 'string', 'max:32', 'regex:/^\+?[0-9][0-9 ()-]{6,30}$/'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $attributes = [
            'role' => 'buyer',
            'phone' => $validated['phone'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ];
        $user = DB::transaction(function () use ($attributes, $validated): User {
            $user = config('auth.global_accounts')
                ? app(GlobalRegistration::class)->register($attributes)
                : User::create($attributes);
            $user->addresses()->create([
                'recipient_name' => $user->name,
                'phone' => $validated['phone'],
                'address_line1' => $validated['address_line1'],
                'city' => $validated['city'],
                'province' => $validated['province'],
                'postal_code' => $validated['postal_code'],
                'is_default' => true,
            ]);

            return $user;
        });

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('registration.destination');
    }
}
