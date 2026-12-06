<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(10)->letters()->numbers()],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Isi password saat ini.',
            'current_password.current_password' => 'Password saat ini salah.',
            'password.required' => 'Isi password baru.',
            'password.confirmed' => 'Ulangi password baru dengan sama persis.',
            'password.different' => 'Password baru harus berbeda dari yang sekarang.',
            'password.min' => 'Password baru minimal 10 karakter.',
            'password.letters' => 'Password baru harus berisi huruf.',
            'password.numbers' => 'Password baru harus berisi angka.',
        ];
    }
}
