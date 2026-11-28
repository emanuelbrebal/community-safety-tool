<?php

namespace App\Http\Requests;

class UpdatePublicationRequest extends StorePublicationRequest
{
    /**
     * Tipo de incidente e urgência não são editáveis.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return collect(parent::rules())->except(['incident_id', 'urgency_id'])->all();
    }
}
