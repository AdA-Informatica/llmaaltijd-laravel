<?php

declare(strict_types=1);

namespace app\Http\Requests\authentication;

use Illuminate\Foundation\Http\FormRequest;

final class RegisterRequest extends FormRequest
{

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|confirmed|min:8',
            'terms' => 'accepted',
        ];
    }

}
