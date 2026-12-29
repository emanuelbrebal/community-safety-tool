<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // autenticação via middleware `auth` na rota
    }

    protected function prepareForValidation(): void
    {
        // O checkbox do front envia "", true ou false.
        $this->merge([
            'anonymous' => filter_var($this->input('anonymous'), FILTER_VALIDATE_BOOLEAN),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'incident_id' => ['required', 'integer', 'exists:incident_type,id'],
            'urgency_id' => ['required', 'integer', 'exists:urgency,id'],
            'anonymous' => ['boolean'],
            'incident_date' => ['required', 'date', 'before_or_equal:'.now(config('app.local_timezone'))->toDateString()],
            'incident_time' => ['required', 'date_format:H:i,H:i:s'],
            'public_place' => ['nullable', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Informe o título da publicação.',
            'message.required' => 'Descreva o que aconteceu.',
            'incident_id.exists' => 'Tipo de incidente inválido.',
            'urgency_id.exists' => 'Urgência inválida.',
            'incident_date.before_or_equal' => 'A data do ocorrido não pode ser futura.',
            'image.mimes' => 'A imagem deve ser jpg, jpeg, png ou webp.',
            'image.max' => 'A imagem deve ter no máximo 5 MB.',
        ];
    }
}
