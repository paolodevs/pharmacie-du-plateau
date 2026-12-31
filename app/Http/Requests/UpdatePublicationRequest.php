<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            'image_publication' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,avif', 'max:10240'],
            'video_publication' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'extensions:mp4,webm', 'max:102400'],
            'supprimer_media' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->hasFile('image_publication') && $this->hasFile('video_publication')) {
                $message = 'Choisissez une image ou une vidéo, mais pas les deux.';
                $validator->errors()->add('image_publication', $message);
                $validator->errors()->add('video_publication', $message);
            }
        });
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
            'image_publication.image' => 'Le fichier image sélectionné est invalide.',
            'image_publication.mimes' => 'L’image doit être au format JPEG, PNG, WebP ou AVIF.',
            'image_publication.max' => 'L’image ne peut pas dépasser 10 Mo.',
            'video_publication.file' => 'Le fichier vidéo sélectionné est invalide.',
            'video_publication.mimetypes' => 'La vidéo doit être au format MP4 ou WebM.',
            'video_publication.extensions' => 'La vidéo doit avoir l’extension MP4 ou WebM.',
            'video_publication.max' => 'La vidéo ne peut pas dépasser 100 Mo.',
            'supprimer_media.boolean' => 'La demande de suppression du média est invalide.',
        ];
    }
}
