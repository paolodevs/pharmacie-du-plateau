@extends('layouts.app')

@section('title', 'Le miel de la pharmacie · Pharmacie du Plateau')
@section('description', 'Miel et cire d’abeille de la Pharmacie du Plateau : formats, prix, retrait et paiement.')

@section('content')
<main id="main-content" data-page="miel">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/miel/cire-miel-bac.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Produit alimentaire</span>
      <h1 class="display-title page-title" data-split-title>Le miel de la pharmacie</h1>
      <p class="lead reveal">Un produit de saison, à retirer à la pharmacie ou à se faire livrer.</p>
    </div>
  </section>
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Produit alimentaire</span></div></nav>
  <section class="section">
    <div class="container">
      <div class="product-layout">
        <img class="reveal" src="/assets/images/miel/cire-miel-deux-formats.jpg" alt="Cire d’abeille et miel de la pharmacie, proposés en deux formats" loading="lazy" style="width:100%;height:auto;border-radius:18px">
        <div class="content-copy">
          <span class="chip">Produit alimentaire · pas un médicament</span>
          <h2>Le miel de la pharmacie</h2>
          <p><strong>Formats et prix :</strong></p>
          <ul>
            <li>Miel, 1 litre : 3 500 F</li>
            <li>Miel, demi-litre : 1 750 F</li>
            <li>Cire d’abeille et miel, 400 g : 1 000 F</li>
            <li>Cire d’abeille et miel, 850 g : 2 000 F</li>
          </ul>
          <p><strong>Disponibilité :</strong> le miel est vendu par saison. En fin de saison, vous pouvez le précommander auprès de la pharmacie.</p>
          <p><strong>Retrait et livraison :</strong> retrait à la pharmacie. Une livraison est possible : renseignez-vous auprès de la pharmacie sur les zones desservies et les frais.</p>
          <p><strong>Paiement :</strong> espèces, MTN, Moov ou Celtiis. </p>
          <div class="button-row" style="margin-top:20px">
<<<<<<< Updated upstream
            <a class="button" href="tel:+2290195132530">Appeler le 01 95 13 25 30</a>
            <a class="button button-secondary" href="{{ route('contact') }}" data-transition>Nous trouver</a>
=======
            <a class="button" href="tel:+2290164050405">Appeler le 01 64 05 04 05</a>
            <a class="button button-secondary" href="contact.html" data-transition>Nous trouver</a>
>>>>>>> Stashed changes
          </div>
          <p class="small muted" style="margin-top:12px">La commande en ligne n’est pas encore disponible : appelez la pharmacie ou passez au comptoir.</p>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection