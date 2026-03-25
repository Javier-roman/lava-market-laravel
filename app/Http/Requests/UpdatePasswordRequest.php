<?php

namespace App\Http\Requests;

use App\Rules\NoPersonalInfo;
use App\Rules\NotCommonPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        $user = Auth::user();

        return [
            'current_password' => ['required', 'current_password'],
            'password'         => [
                'required',
                'confirmed',
                Password::min(8)->mixedCase()->numbers(),
                new NotCommonPassword(),
                new NoPersonalInfo($user->name, $user->email),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.current_password' => 'CURRENT_CIPHER incorrecto.',
            'password.confirmed'                => 'NEW_KEY y CONFIRM_KEY no coinciden.',
            'password.min'                      => 'NEW_KEY debe tener mínimo 8 caracteres.',
        ];
    }
}
