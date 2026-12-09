@extends('layouts.app')

@section('title', 'Contact & itinéraire · Pharmacie du Plateau')
@section('description', 'Pharmacie du Plateau, rue de l’OPT à Parakou : adresse, téléphones et horaires.')

@section('content')
<main id="main-content" data-page="contact">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/pharmacie/facade-vue-large.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Nous joindre</span>
      <h1 class="display-title page-title" data-split-title>Contact & itinéraire</h1>
      <p class="lead reveal">Retrouvez nos coordonnées à Parakou. Le plus simple : nous appeler ou passer à la pharmacie.</p>
    </div>
  </section>
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Nous joindre</span></div></nav>
  <section class="section">
    <div class="container">
      <div class="card-grid two">
        <article class="surface-card" id="telephone">
          <span class="eyebrow">Téléphone</span>
          <h3 data-contact-value="phone">01 64 05 04 05 / 01 95 13 25 30</h3>
          <p>Du lundi au samedi de 8 h à 22 h, et 24 h sur 24 pendant la semaine de garde.</p>
        </article>
        <article class="surface-card" id="adresse">
          <span class="eyebrow">Adresse</span>
          <h3 data-contact-value="address">Rue de l’OPT, Dokparou-Est (quartier Amawignon), Parakou — îlot 2374</h3>
          <p>Boîte postale : 02 BP 1806 Parakou.</p>
          <a class="button button-secondary" href="#itineraire" data-map-link>Ouvrir l’itinéraire</a>
        </article>
      </div>

      <div class="product-layout" style="align-items:start;margin-top:34px">
        <div id="ecrire">
          <span class="eyebrow">Nous écrire</span>
          <h2 style="font-size:1.8rem">Une question ?</h2>
          <div class="notice notice-warning" style="margin:18px 0">
            <span class="notice-icon" aria-hidden="true">i</span>
            <p>Ne communiquez aucune information de santé ni aucune ordonnance par le site. En cas d’urgence médicale, appelez les services d’urgence ou rendez-vous au centre de santé le plus proche.</p>
          </div>
          <p>Le formulaire de contact en ligne n’est pas encore disponible. Pour toute question pratique (horaires, disponibilité d’un produit, commande de miel), appelez-nous ou passez à la pharmacie.</p>
        </div>

        <div id="itineraire">
          <span class="eyebrow">Itinéraire</span>
          <h2 style="font-size:1.8rem">Nous trouver à Parakou</h2>
          <p>Rue de l’OPT, quartier Amawignon (Dokparou-Est). Le bouton « Ouvrir l’itinéraire » lance une recherche dans votre application de cartes.</p>
          <div class="photo-placeholder" style="min-height:230px">
            <div>
              <strong>Carte non intégrée</strong>
              <span>Utilisez « Ouvrir l’itinéraire » ci-dessus. Un repère connu du quartier sera ajouté une fois validé.</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection