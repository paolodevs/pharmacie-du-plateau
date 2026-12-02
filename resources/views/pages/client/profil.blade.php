@extends('layouts.app')

@section('title', 'Mon profil · Pharmacie du Plateau')
@section('description', 'Consultez les informations de votre compte client.')

@section('content')
<main id="main-content" data-page="profil">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="index.html" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="espace-client.html" data-transition>Espace client</a>
        <span aria-hidden="true">/</span>
        <span>Mon profil</span>
      </div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Mon profil</h1>
      <p class="lead reveal">Les informations de votre compte.</p>
    </div>
  </section>
  <section class="section">
    <div class="narrow">
      <div class="form-panel">
        <div class="field">
          <span class="muted small">Nom</span>
          <p><strong>{{ auth()->user()->name }}</strong></p>
        </div>
        <div class="field">
          <span class="muted small">Adresse e-mail</span>
          <p><strong>{{ auth()->user()->email }}</strong></p>
        </div>
        <p class="small muted">Pour modifier ces informations ou supprimer votre compte, contactez la pharmacie au 01 95 13 25 30 ou directement au comptoir.</p>
        <form method="POST" action="/deconnexion">
          @csrf
          <button class="button button-secondary" type="submit">Me déconnecter</button>
        </form>
      </div>
    </div>
  </section>
</main>
@endsection