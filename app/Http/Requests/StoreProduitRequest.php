<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProduitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'categorie' => ['required', Rule::in(['catalogue', 'miel'])],
            'nom' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'format' => ['nullable', 'string', 'max:160'],
            'prix_fcfa' => ['nullable', 'integer', 'between:0,10000000'],
            'position' => ['sometimes', 'required', 'integer', 'between:0,9999'],
            'visible' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'categorie.required' => 'La catégorie est obligatoire.',
            'categorie.in' => 'La catégorie sélectionnée est invalide.',
            'nom.required' => 'Le nom du produit est obligatoire.',
            'nom.max' => 'Le nom ne peut pas dépasser 160 caractères.',
            'description.max' => 'La description ne peut pas dépasser 500 caractères.',
            'format.max' => 'Le format ne peut pas dépasser 160 caractères.',
            'prix_fcfa.integer' => 'Le prix doit être un nombre entier.',
            'prix_fcfa.between' => 'Le prix doit être compris entre 0 et 10 000 000 FCFA.',
            'position.integer' => 'La position doit être un nombre entier.',
            'position.between' => 'La position doit être comprise entre 0 et 9 999.',
            'visible.boolean' => 'La visibilité indiquée est invalide.',
        ];
    }
}
