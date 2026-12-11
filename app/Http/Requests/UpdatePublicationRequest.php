<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'titre' => ['required', 'string', 'max:160'],
            'resume' => ['required', 'string', 'max:500'],
            'contenu' => ['required', 'string', 'max:20000'],
        ];
    }

    public function messages(): array
    {
        return [
            'titre.required' => 'Le titre est obligatoire.',
            'titre.max' => 'Le titre ne peut pas dépasser 160 caractères.',
            'resume.required' => 'Le résumé est obligatoire.',
            'resume.max' => 'Le résumé ne peut pas dépasser 500 caractères.',
            'contenu.required' => 'Le contenu est obligatoire.',
            'contenu.max' => 'Le contenu ne peut pas dépasser 20 000 caractères.',
        ];
    }
}
