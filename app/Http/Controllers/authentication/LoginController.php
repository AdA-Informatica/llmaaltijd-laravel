<?php

declare(strict_types=1);

namespace App\Http\Controllers\authentication;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class LoginController
{

    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->isMethod('GET')) {
            return view('authentication.login');
        }

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string']
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'password' => __('messages.authentication.invalid_credentials')
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home.index'));
    }

}
