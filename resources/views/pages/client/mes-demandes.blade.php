@extends('layouts.app')

@section('title', 'Mes demandes · Pharmacie du Plateau')
@section('description', 'Les demandes en ligne ne sont pas encore disponibles. Contactez directement la pharmacie.')

@section('content')
<main id="main-content" data-page="mes-demandes">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('espace-client') }}" data-transition>Espace client</a>
        <span aria-hidden="true">/</span>
        <span>Mes demandes</span>
      </div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Mes demandes</h1>
      <p class="lead reveal">Le suivi des demandes en ligne n’est pas encore disponible.</p>
    </div>
  </section>
  <section class="section">
    <div class="narrow content-copy">
      <div class="notice notice-danger">
        <span class="notice-icon" aria-hidden="true">!</span>
        <p>N’envoyez aucune ordonnance par ce site : l’envoi d’ordonnance en ligne n’est pas disponible, et aucun médicament n’est vendu à distance.</p>
      </div>

      <h2>Pour une demande ou une question</h2>
<<<<<<< Updated upstream
      <p>Appelez le 01 95 13 25 30 ou passez à la pharmacie, du lundi au samedi de 8 h à 22 h, et 24 h sur 24 pendant la semaine de garde. Vous pouvez aussi écrire depuis la <a href="{{ route('contact') }}" data-transition>page Contact</a>, sans donnée de santé.</p>
=======
      <p>Appelez le 01 64 05 04 05 ou passez à la pharmacie, du lundi au samedi de 8 h à 22 h, et 24 h sur 24 pendant la semaine de garde. Vous pouvez aussi écrire depuis la <a href="contact.html" data-transition>page Contact</a>, sans donnée de santé.</p>
>>>>>>> Stashed changes

      <h2>Ordonnances</h2>
      <p>Présentez votre ordonnance directement au comptoir. Le pharmacien vous délivre vos médicaments selon la réglementation et vous conseille sur leur bon usage.</p>
    </div>
  </section>
</main>
@endsection