<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'formats' => ['sometimes', 'array', 'max:20'],
            'formats_present' => ['sometimes', 'boolean'],
            'formats.*.id' => ['prohibited'],
            'formats.*.format' => ['required', 'string', 'max:160'],
            'formats.*.prix_fcfa' => ['nullable', 'integer', 'between:0,10000000'],
            'formats.*.image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'extensions:jpg,jpeg,png,webp,avif', 'max:10240'],
            'formats.*.remove_image' => ['sometimes', 'boolean'],
            'media_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'extensions:jpg,jpeg,png,webp,avif', 'max:10240'],
            'media_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'extensions:mp4,webm', 'max:102400'],
            'supprimer_media' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->hasFile('media_image') && $this->hasFile('media_video')) {
                    $validator->errors()->add('media_image', 'Choisissez une image ou une vidéo, mais pas les deux.');
                }

                if ($this->input('categorie') === 'miel'
                    && empty($this->input('formats'))
                    && blank($this->input('format'))) {
                    $validator->errors()->add('formats', 'Ajoutez au moins un format pour ce miel.');
                }
            },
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
            'media_video.mimetypes' => 'La vidéo doit être au format MP4 ou WebM.',
            'media_video.extensions' => 'La vidéo doit avoir l’extension MP4 ou WebM.',
            'media_video.max' => 'La vidéo ne peut pas dépasser 100 Mo.',
        ];
    }
}
