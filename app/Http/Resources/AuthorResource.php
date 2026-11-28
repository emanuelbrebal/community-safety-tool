<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * Autor de uma publicação. Expõe somente o necessário para exibição.
 */
class AuthorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'surname' => $this->surname,
            'profile_picture' => $this->profile_picture,
            'profile_picture_url' => $this->profile_picture
                ? Storage::disk('media')->url(ltrim($this->profile_picture, '/'))
                : null,
        ];
    }
}
