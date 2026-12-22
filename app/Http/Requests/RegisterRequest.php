<?php

namespace App\Http\Requests;

use App\Models\Community;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // rota protegida por `guest`
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('invite_code'))) {
            $this->merge(['invite_code' => strtoupper(trim($this->input('invite_code')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'min:2', 'max:30'],
            'surname' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'terms' => ['accepted'],
            'invite_code' => ['required', 'string', 'max:32', function ($attribute, $value, $fail) {
                $existe = Community::where('invite_code', $value)->where('active', true)->exists();
                if (! $existe) {
                    $fail('Código de convite inválido. Peça o código ao síndico ou administrador da sua comunidade.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'Informe seu nome.',
            'surname.required' => 'Informe seu sobrenome.',
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'password.required' => 'Crie uma senha.',
            'terms.accepted' => 'É preciso aceitar os termos de uso e a política de privacidade.',
            'invite_code.required' => 'Informe o código de convite da sua comunidade.',
        ];
    }
}
