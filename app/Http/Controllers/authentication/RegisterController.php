<?php

declare(strict_types=1);

namespace App\Http\Controllers\authentication;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class RegisterController
{

    public function __invoke(Request $request): View|RedirectResponse
    {
        if ($request->isMethod("GET")) return view ('authentication.register');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique(User::class, 'email'),
            ],
            'password' => 'required|string|min:8|confirmed',
            'terms' => 'accepted'
        ]);

        $user = new User();
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = $validated['password'];
        $user->save();

        return redirect()->route('login');
    }

}
