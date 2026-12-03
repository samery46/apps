<?php

namespace App\Filament\Pages\Auth;

use Filament\Pages\Auth\Login;
use Filament\Support\Enums\MaxWidth;
use Illuminate\Contracts\Support\Htmlable;

class CustomLogin extends Login
{
    protected static string $view = 'filament.pages.auth.login';

    public function getMaxWidth(): MaxWidth | string | null
    {
        return MaxWidth::FourExtraLarge;
    }

    public function getHeading(): string | Htmlable
    {
        return 'Masuk ke Akun Anda';
    }

    public function getSubHeading(): string | Htmlable | null
    {
        return 'Gunakan email perusahaan yang terdaftar untuk mengakses panel.';
    }
}
