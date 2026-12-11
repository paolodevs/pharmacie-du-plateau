@extends('layouts.app')

@section('title', 'Mes commandes · Pharmacie du Plateau')
@section('description', 'Les commandes en ligne ne sont pas disponibles. Informations pour le miel et les demandes de disponibilité.')

@section('content')
<main id="main-content" data-page="mes-commandes">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('espace-client') }}" data-transition>Espace client</a>
        <span aria-hidden="true">/</span>
        <span>Mes commandes</span>
      </div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Mes commandes</h1>
      <p class="lead reveal">Les commandes en ligne ne sont pas disponibles.</p>
    </div>
  </section>
  <section class="section">
    <div class="narrow content-copy">
      <div class="notice notice-warning">
        <span class="notice-icon" aria-hidden="true">i</span>
        <p>Les commandes en ligne ne sont pas disponibles. Pour le miel : passez à la pharmacie ou appelez le 01 95 13 25 30. Pour savoir si un produit est disponible, faites une demande à l’équipe.</p>
      </div>
      <p><a class="button" href="{{ route('mes-demandes') }}" data-transition>Faire une demande</a></p>
    </div>
  </section>
</main>
@endsection