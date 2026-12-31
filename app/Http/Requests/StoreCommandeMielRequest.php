<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommandeMielRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'client' && (bool) $this->user()?->actif;
    }

    public function rules(): array
    {
        return [
            'produit_id' => [
                'required',
                'integer',
                Rule::exists('produits', 'id')->where(fn (Builder $query) => $query
                    ->where('categorie', 'miel')
                    ->where('visible', true)),
            ],
            'produit_format_id' => [
                'nullable',
                'integer',
                Rule::exists('produit_formats', 'id')->where(fn (Builder $query) => $query
                    ->where('produit_id', $this->input('produit_id'))),
            ],
            'quantite' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function messages(): array
    {
        return [
            'produit_id.required' => 'Choisissez un miel présenté sur le site.',
            'produit_id.exists' => 'Ce miel n’est plus disponible à la commande en ligne.',
            'produit_format_id.exists' => 'Choisissez un format de ce miel.',
            'quantite.required' => 'Indiquez le nombre de pots souhaité.',
            'quantite.integer' => 'La quantité doit être un nombre entier.',
            'quantite.min' => 'La quantité minimale est un pot.',
            'quantite.max' => 'La quantité maximale par commande est de 99 pots.',
        ];
    }
}
