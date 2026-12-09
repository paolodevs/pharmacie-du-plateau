@extends('layouts.app')

@section('title', 'Changer mon mot de passe · Pharmacie du Plateau')
@section('description', 'Modifiez le mot de passe de votre compte.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="mot-de-passe">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Mon mot de passe</span></div>
      <span class="eyebrow reveal">Mon compte</span>
      <h1 class="display-title page-title" data-split-title>Changer mon mot de passe</h1>
      <p class="lead reveal">
        @if ($obligatoire)
          Votre mot de passe est provisoire : choisissez le vôtre pour continuer.
        @else
          Pour votre sécurité, vos autres appareils seront déconnectés après le changement.
        @endif
      </p>
    </div>
  </section>
  <section class="section">
    <div class="narrow">
      @if (session('status'))
        <div class="notice" style="margin-bottom:20px" role="status"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" style="margin-bottom:20px" role="alert"><span class="notice-icon">!</span><p>{{ $errors->first() }}</p></div>
      @endif
      <form class="form-panel" method="POST" action="{{ route('password.update') }}">
        @csrf
        @method('PUT')
        <div class="field"><label for="mdp-actuel">Mot de passe actuel</label><input id="mdp-actuel" name="current_password" type="password" autocomplete="current-password" required></div>
        <div class="field"><label for="mdp-nouveau">Nouveau mot de passe</label><input id="mdp-nouveau" name="password" type="password" autocomplete="new-password" minlength="8" required>
          <span class="small muted">8 caractères minimum, 12 pour le personnel de la pharmacie.</span></div>
        <div class="field"><label for="mdp-confirm">Confirmez le nouveau mot de passe</label><input id="mdp-confirm" name="password_confirmation" type="password" autocomplete="new-password" required></div>
        <button class="button" type="submit">Enregistrer</button>
        @unless ($obligatoire)
          <p class="small muted" style="margin-top:15px"><a href="{{ route(auth()->user()->accueil()) }}" data-transition>Retour à mon espace</a></p>
        @endunless
      </form>
    </div>
  </section>
</main>
@endsection
