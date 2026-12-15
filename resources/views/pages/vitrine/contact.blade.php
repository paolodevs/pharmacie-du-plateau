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
          <a class="button button-secondary" href="https://www.google.com/maps/dir/?api=1&amp;destination=Pharmacie+du+Plateau%2C+Rue+de+l%27OPT%2C+Parakou%2C+B%C3%A9nin" target="_blank" rel="noopener noreferrer">Ouvrir l’itinéraire</a>
        </article>
      </div>

      <div class="product-layout" style="align-items:start;margin-top:34px">
        <div id="ecrire">
          <span class="eyebrow">Nous écrire</span>
          <h2 style="font-size:1.8rem">Une question ?</h2>
          
          <p>Le formulaire de contact en ligne n’est pas encore disponible. Pour toute question pratique (horaires, disponibilité d’un produit, commande de miel), appelez-nous ou passez à la pharmacie.</p>
        </div>

        <div id="itineraire">
          <span class="eyebrow">Itinéraire</span>
          <h2 style="font-size:1.8rem">Nous trouver à Parakou</h2>
          <p>Rue de l’OPT, quartier Amawignon (Dokparou-Est). La carte affiche la recherche de la pharmacie à Parakou.</p>
          <iframe
            title="Carte Google Maps de la Pharmacie du Plateau à Parakou"
            src="https://www.google.com/maps?q=Pharmacie%20du%20Plateau%2C%20Rue%20de%20l%27OPT%2C%20Dokparou-Est%2C%20Parakou%2C%20B%C3%A9nin&amp;output=embed"
            width="100%"
            height="320"
            style="display:block;border:0;border-radius:var(--radius-m);"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
            allowfullscreen>
          </iframe>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection