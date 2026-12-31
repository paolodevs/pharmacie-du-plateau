<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransfererDemandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->aPermission('demandes.repondre') ?? false;
    }

    public function rules(): array
    {
        return [
            'nouveau_responsable_id' => ['required', 'integer', 'exists:users,id'],
            'motif' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'nouveau_responsable_id.required' => 'Choisissez un membre du personnel.',
            'nouveau_responsable_id.exists' => 'Le membre du personnel choisi n’existe pas.',
            'motif.max' => 'Le motif ne peut pas dépasser 500 caractères.',
        ];
    }
}
