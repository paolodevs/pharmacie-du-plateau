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

  <form class="surface-card admin-publication-form" method="POST" action="{{ $publication->exists ? route('publications.update', $publication) : route('publications.store') }}">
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
    <div class="button-row">
      <button class="button" type="submit">Enregistrer en brouillon</button>
      <a class="button button-secondary" href="{{ route('admin-publications') }}">Annuler</a>
    </div>
  </form>
@endsection
