@extends('layouts.app')

@section('title', 'Créer un compte · Pharmacie du Plateau')
@section('description', 'Créez votre compte client de la Pharmacie du Plateau.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="inscription">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Créer un compte</span></div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Créer un compte</h1>
      <p class="lead reveal">Un compte vous permettra de suivre vos commandes et vos demandes.</p>
    </div>
  </section>
  <section class="section">
    <div class="narrow">
      @if ($errors->any())
        <div class="notice notice-danger" style="margin-bottom:20px" role="alert"><span class="notice-icon">!</span><p>@foreach ($errors->all() as $erreur){{ $erreur }}@if (! $loop->last)<br>@endif @endforeach</p></div>
      @endif
      <form class="form-panel" method="POST" action="{{ route('register.store') }}">
        @csrf
        <div class="field"><label for="reg-name">Nom et prénom</label><input id="reg-name" name="name" value="{{ old('name') }}" autocomplete="name" required></div>
        <div class="field"><label for="reg-email">Adresse e-mail</label><input id="reg-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
        <div class="field"><label for="reg-password">Mot de passe (8 caractères au minimum)</label><input id="reg-password" name="password" type="password" autocomplete="new-password" required></div>
        <div class="field"><label for="reg-password-confirm">Confirmez le mot de passe</label><input id="reg-password-confirm" name="password_confirmation" type="password" autocomplete="new-password" required></div>
        <div class="checkbox-row">
          <input id="reg-conditions" type="checkbox" name="accepte_conditions" value="1" @checked(old('accepte_conditions')) required>
          <label for="reg-conditions">J’ai lu la <a href="{{ route('confidentialite') }}" target="_blank" rel="noopener">politique de confidentialité</a> et les <a href="{{ route('conditions') }}" target="_blank" rel="noopener">conditions d’utilisation</a>, et je les accepte.</label>
        </div>
        <button class="button" type="submit">Créer mon compte</button>
        <p class="small muted" style="margin-top:15px">Vous avez déjà un compte ? <a href="{{ route('login') }}" data-transition>Se connecter</a></p>
      </form>
    </div>
  </section>
</main>
@endsection