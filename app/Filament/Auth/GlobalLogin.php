<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

class GlobalLogin extends Login
{
    protected function getEmailFormComponent(): Component
    {
        if (! config('auth.global_accounts')) {
            return parent::getEmailFormComponent();
        }

        return TextInput::make('email')
            ->label('Email atau username')
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->maxLength(191);
    }
}
