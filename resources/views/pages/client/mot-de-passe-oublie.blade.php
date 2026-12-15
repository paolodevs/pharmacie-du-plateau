@extends('layouts.app')

@section('title', 'Mot de passe oublié · Pharmacie du Plateau')
@section('description', 'Recevez par e-mail un lien pour choisir un nouveau mot de passe.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="mot-de-passe-oublie">
  <section class="section">
    <div class="narrow">
      @if (session('status'))
        <div class="notice" style="margin-bottom:20px" role="status"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" style="margin-bottom:20px" role="alert"><span class="notice-icon">!</span><p>{{ $errors->first() }}</p></div>
      @endif
      <form class="form-panel" method="POST" action="{{ route('password.email') }}">
        @csrf
        <div class="field"><label for="oubli-email">Adresse e-mail</label><input id="oubli-email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required></div>
        <button class="button" type="submit">Recevoir le lien</button>
        <p class="small muted" style="margin-top:15px"><a href="{{ route('login') }}" data-transition>Retour à la connexion</a></p>
      </form>
    </div>
  </section>
</main>
@endsection
