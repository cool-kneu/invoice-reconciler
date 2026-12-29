<?php

namespace App\Modules\Auth\Http;

use Illuminate\Contracts\View\View;

class ShowLoginController
{
    public function __invoke(): View
    {
        return view('auth.login');
    }
}
