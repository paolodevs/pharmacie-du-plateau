@extends('layouts.app')

@section('title', 'Connexion · Pharmacie du Plateau')
@section('description', 'Connectez-vous à votre espace client de la Pharmacie du Plateau.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="connexion">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Connexion</span></div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Connexion</h1>
      <p class="lead reveal">Accédez à votre espace pour suivre vos commandes et vos demandes.</p>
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
      <form class="form-panel" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="field"><label for="login-email">Adresse e-mail</label><input id="login-email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></div>
        <div class="field"><label for="login-password">Mot de passe</label><input id="login-password" name="password" type="password" autocomplete="current-password" required></div>
        <div class="checkbox-row"><input id="login-remember" type="checkbox" name="remember" value="1"><label for="login-remember">Rester connecté sur cet appareil</label></div>
        <button class="button" type="submit">Se connecter</button>
        <p class="small muted" style="margin-top:15px"><a href="{{ route('password.request') }}" data-transition>Mot de passe oublié ?</a></p>
        <p class="small muted" style="margin-top:15px">Pas encore de compte ? <a href="{{ route('register') }}" data-transition>Créer un compte</a></p>
      </form>
    </div>
  </section>
</main>
@endsection