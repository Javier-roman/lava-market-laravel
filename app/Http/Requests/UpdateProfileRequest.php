<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore(Auth::id())],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'NODE_NAME requerido.',
            'email.unique'   => 'COMM_LINK ya vinculado a otro nodo.',
            'email.email'    => 'Formato de COMM_LINK inválido.',
        ];
    }
}
