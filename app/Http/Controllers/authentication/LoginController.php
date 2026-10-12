<?php

declare(strict_types=1);

namespace App\Http\Controllers\authentication;

use App\Http\Requests\authentication\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class LoginController
{

    public function create(): View
    {
        return view('authentication.login');
    }

    public function store(LoginRequest $request): View|RedirectResponse
    {

        $credentials = $request->validated();

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'password' => __('messages.authentication.invalid_credentials')
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home.index'));
    }

}
