@extends('layouts.app')

@section('title', 'Nouveau mot de passe · Pharmacie du Plateau')
@section('description', 'Choisissez un nouveau mot de passe pour votre compte.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="nouveau-mot-de-passe">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Nouveau mot de passe</span></div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Nouveau mot de passe</h1>
      <p class="lead reveal">Choisissez un mot de passe d’au moins 8 caractères (12 pour le personnel de la pharmacie).</p>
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
      <form class="form-panel" method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field"><label for="nv-email">Adresse e-mail</label><input id="nv-email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required></div>
        <div class="field"><label for="nv-password">Nouveau mot de passe</label><input id="nv-password" name="password" type="password" autocomplete="new-password" minlength="8" required></div>
        <div class="field"><label for="nv-confirm">Confirmez le mot de passe</label><input id="nv-confirm" name="password_confirmation" type="password" autocomplete="new-password" required></div>
        <button class="button" type="submit">Enregistrer le mot de passe</button>
      </form>
    </div>
  </section>
</main>
@endsection
