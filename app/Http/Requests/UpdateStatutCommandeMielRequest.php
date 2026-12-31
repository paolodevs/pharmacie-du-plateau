<?php

namespace App\Http\Requests;

use App\Models\CommandeMiel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatutCommandeMielRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->aPermission('catalogue.gerer') ?? false;
    }

    public function rules(): array
    {
        return [
            'statut' => ['required', Rule::in(array_keys(CommandeMiel::STATUTS))],
        ];
    }

    public function messages(): array
    {
        return [
            'statut.required' => 'Choisissez le nouvel état de la commande.',
            'statut.in' => 'Cet état de commande n’est pas reconnu.',
        ];
    }
}
