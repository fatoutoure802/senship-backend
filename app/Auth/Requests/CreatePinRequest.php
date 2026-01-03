<?php
namespace App\Auth\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => [
                'required',
                'string',
                'regex:/^\+[1-9]\d{1,14}$/',
                'exists:users,phone',
            ],
            'pin' => [
                'required',
                'string',
                'digits:4',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'Le numéro de téléphone est requis.',
            'phone.exists' => 'Utilisateur non trouvé.',
            'pin.required' => 'Le code PIN est requis.',
            'pin.digits' => 'Le code PIN doit contenir exactement 4 chiffres.',
        ];
    }
}
