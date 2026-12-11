@extends('layouts.app')

@section('title', 'Le miel de la pharmacie · Pharmacie du Plateau')
@section('description', 'Miel et cire d’abeille de la Pharmacie du Plateau : formats et prix indicatifs.')

@section('content')
<main id="main-content" data-page="miel">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/miel/cire-miel-bac.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Produit alimentaire</span>
      <h1 class="display-title page-title" data-split-title>Le miel de la pharmacie</h1>
      <p class="lead reveal">Un produit de saison, à découvrir à la pharmacie.</p>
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
          @if ($produits->isEmpty())
            <p>Aucun produit n’est actuellement affiché.</p>
          @else
            <ul>
              @foreach ($produits as $produit)
                <li>
                  {{ $produit->nom }}
                  @if ($produit->format && ! str_contains(mb_strtolower($produit->nom), mb_strtolower($produit->format)))
                    — {{ $produit->format }}
                  @endif
                  : {{ $produit->prix_fcfa === null ? 'Prix en pharmacie' : number_format($produit->prix_fcfa, 0, ',', ' ').' FCFA' }}
                  @if ($produit->prix_fcfa !== null)
                    <span class="small muted">(prix indicatif, à confirmer en pharmacie)</span>
                  @endif
                </li>
              @endforeach
            </ul>
          @endif
          <p><strong>Disponibilité :</strong> le miel est un produit de saison. Contactez la pharmacie ou passez au comptoir pour vérifier sa disponibilité.</p>
          <p><strong>Retrait :</strong> les modalités de retrait et de règlement sont à confirmer directement auprès de la pharmacie.</p>
          <div class="button-row" style="margin-top:20px">
            <a class="button" href="tel:+2290164050405">Appeler le 01 64 05 04 05</a>
            <a class="button button-secondary" href="tel:+2290195132530">Appeler le 01 95 13 25 30</a>
            <a class="button button-secondary" href="{{ route('contact') }}" data-transition>Nous trouver</a>
          </div>
          <p class="small muted" style="margin-top:12px">La commande en ligne n’est pas disponible : appelez la pharmacie ou passez au comptoir.</p>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection