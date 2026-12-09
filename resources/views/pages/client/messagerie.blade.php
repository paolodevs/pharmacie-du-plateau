@extends('layouts.app')

@section('title', 'Messagerie · Pharmacie du Plateau')
@section('description', 'Contactez la pharmacie pour une question pratique. Ne communiquez aucune donnée de santé.')

@section('content')
<main id="main-content" data-page="messagerie">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('espace-client') }}" data-transition>Espace client</a>
        <span aria-hidden="true">/</span>
        <span>Messagerie</span>
      </div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Messagerie</h1>
      <p class="lead reveal">La messagerie en ligne avec la pharmacie sera bientôt disponible. En attendant, contactez-nous directement.</p>
    </div>
  </section>
  <section class="section">
    <div class="narrow content-copy">
      <div class="notice notice-danger">
        <span class="notice-icon" aria-hidden="true">!</span>
        <p>En cas d’urgence médicale, n’utilisez pas ce site : appelez les services d’urgence ou rendez-vous au centre de santé le plus proche.</p>
      </div>

      <h2>Contacter la pharmacie</h2>
<<<<<<< Updated upstream
      <p>Pour une question pratique (horaires, disponibilité d’un produit, commande de miel), appelez le 01 95 13 25 30 ou passez à la pharmacie, du lundi au samedi de 8 h à 22 h, et 24 h sur 24 pendant la semaine de garde.</p>
      <p>Vous pouvez aussi nous écrire depuis la <a href="{{ route('contact') }}" data-transition>page Contact</a>.</p>
=======
      <p>Pour une question pratique (horaires, disponibilité d’un produit, commande de miel), appelez le 01 64 05 04 05 ou passez à la pharmacie, du lundi au samedi de 8 h à 22 h, et 24 h sur 24 pendant la semaine de garde.</p>
      <p>Vous pouvez aussi nous écrire depuis la <a href="contact.html" data-transition>page Contact</a>.</p>
>>>>>>> Stashed changes

      <h2>À savoir avant d’écrire</h2>
      <p>Ne communiquez aucune information de santé (symptôme, traitement, ordonnance) par le site. Pour toute question de ce type, adressez-vous directement au pharmacien, au comptoir ou par téléphone.</p>
    </div>
  </section>
</main>
@endsection