<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Auth::check();
    }

    public function rules(): array
    {
        return [
            'subject'  => ['required', 'string', 'max:255'],
            'message'  => ['required', 'string', 'min:5', 'max:5000'],
            'priority' => ['required', 'in:low,medium,high,critical'],
        ];
    }

    public function messages(): array
    {
        return [
            'subject.required'  => 'SUBJECT_LINE requerido.',
            'message.min'       => 'LOG_MESSAGE_DATA mínimo 5 caracteres.',
            'priority.in'       => 'PRIORITY_LEVEL no reconocido por el sistema.',
        ];
    }
}
