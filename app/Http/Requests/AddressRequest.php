<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return self::addressRules() + ['is_default' => ['sometimes', 'boolean']];
    }

    public function messages(): array
    {
        return self::addressMessages();
    }

    // folosite și la checkout, cu prefixul „shipping.”
    public static function addressRules(string $prefix = ''): array
    {
        return [
            $prefix . 'email' => ['required', 'email', 'max:255'],
            $prefix . 'first_name' => ['required', 'string', 'max:255'],
            $prefix . 'last_name' => ['required', 'string', 'max:255'],
            $prefix . 'phone_number' => ['required', 'string', 'max:20'],
            $prefix . 'state' => ['required', 'string', 'max:45'],
            $prefix . 'city' => ['required', 'string', 'max:45'],
            $prefix . 'zipcode' => ['required', 'string', 'max:20'],
            $prefix . 'address' => ['required', 'string', 'max:255'],
        ];
    }

    public static function addressMessages(string $prefix = ''): array
    {
        return [
            $prefix . '*.required' => 'Acest câmp este obligatoriu.',
            $prefix . '*.string' => 'Valoarea introdusă nu este validă.',
            $prefix . '*.max' => 'Poți introduce cel mult :max caractere.',
            $prefix . 'email.email' => 'Adresa de e-mail nu este validă.',
        ];
    }
}
