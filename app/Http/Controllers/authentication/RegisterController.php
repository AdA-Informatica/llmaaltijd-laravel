<?php

declare(strict_types=1);

namespace App\Http\Controllers\authentication;

use App\Http\Requests\authentication\RegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

final class RegisterController
{

    public function create(): View
    {
        return view('authentication.register');
    }

    public function store(RegisterRequest $request): View|RedirectResponse
    {
        $validated = $request->validated();

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password'])
        ]);

        return redirect()->route('login');
    }

}
