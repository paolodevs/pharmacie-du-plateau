@extends('layouts.admin')

@section('title', ($publication->exists ? 'Modifier' : 'Créer').' une publication · Pharmacie du Plateau')
@section('description', 'Édition d’une publication de sensibilisation.')
@section('page', 'admin-publications')
@section('crumb', $publication->exists ? 'Modifier une publication' : 'Nouvelle publication')
@section('heading', $publication->exists ? 'Modifier une publication' : 'Nouvelle publication')
@section('lead', 'Le contenu est enregistré en texte brut et affiché sans interprétation HTML.')
@section('reel', true)

@section('content')
  @if ($errors->any())
    <div class="notice notice-warning" role="alert">
      <ul>
        @foreach ($errors->all() as $erreur)
          <li>{{ $erreur }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form class="surface-card admin-publication-form" method="POST" action="{{ $publication->exists ? route('publications.update', $publication) : route('publications.store') }}" enctype="multipart/form-data" data-publication-form>
    @csrf
    @if ($publication->exists)
      @method('PUT')
    @endif
    <div class="form-group">
      <label for="titre">Titre</label>
      <input id="titre" name="titre" type="text" maxlength="160" required value="{{ old('titre', $publication->titre) }}">
      @error('titre')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-group">
      <label for="resume">Résumé</label>
      <textarea id="resume" name="resume" maxlength="500" required rows="3">{{ old('resume', $publication->resume) }}</textarea>
      @error('resume')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <div class="form-group">
      <label for="contenu">Contenu</label>
      <textarea id="contenu" name="contenu" maxlength="20000" required rows="16">{{ old('contenu', $publication->contenu) }}</textarea>
      @error('contenu')<p class="form-error">{{ $message }}</p>@enderror
    </div>
    <fieldset class="admin-media-fieldset" data-media-fieldset>
      <legend>Média de la publication</legend>
      <p class="small muted">Ajoutez une image ou une vidéo (facultatif). Un nouveau fichier remplacera le média enregistré après validation du formulaire.</p>

      @if ($publication->exists && $publication->media_path)
        <div class="admin-media-preview">
          <strong>Média actuellement enregistré</strong>
          @if ($publication->media_type === 'image')
            <img src="{{ Storage::disk('public')->url($publication->media_path) }}" alt="Média actuel de la publication">
          @elseif ($publication->media_type === 'video')
            <video src="{{ Storage::disk('public')->url($publication->media_path) }}" controls preload="metadata"></video>
          @endif
          <label class="admin-media-choice">
            <span>Supprimer le média actuellement enregistré</span>
            <input type="checkbox" name="supprimer_media" value="1" @checked(old('supprimer_media'))>
          </label>
        </div>
      @endif

      <div class="admin-media-options">
        <label class="admin-media-choice">
          <span>Image</span>
          <input type="file" name="image_publication" accept="image/jpeg,image/png,image/webp,image/avif" data-media-input="image">
        </label>
        <label class="admin-media-choice">
          <span>Vidéo</span>
          <input type="file" name="video_publication" accept="video/mp4,video/webm,.mp4,.webm" data-media-input="video">
        </label>
      </div>

      <div class="admin-media-preview" data-media-preview hidden>
        <div class="admin-media-preview-head">
          <strong data-media-type role="status" aria-live="polite">Type de média</strong>
          <button class="button button-small button-secondary" type="button" data-media-remove>Retirer le fichier sélectionné</button>
        </div>
        <img data-media-image alt="Aperçu de l’image sélectionnée" hidden>
        <video data-media-video controls hidden></video>
      </div>
    </fieldset>
    <div class="button-row">
      <button class="button" type="submit">Enregistrer en brouillon</button>
      <a class="button button-secondary" href="{{ route('admin-publications') }}">Annuler</a>
    </div>
  </form>
@endsection
