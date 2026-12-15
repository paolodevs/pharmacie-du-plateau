@extends('layouts.app')

@section('title', 'Catalogue informatif · Pharmacie du Plateau')
@section('description', 'Les familles de produits proposées à la pharmacie : cosmétiques et consommables médicaux.')

@section('content')
@php
  $cosmetiques = $produits->where('position', '<=', 6);
  $consommables = $produits->where('position', '>', 6);
@endphp
<main id="main-content" data-page="catalogue">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/catalogue/cosmetiques-vitrine.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Rubriques</span>
      <h1 class="display-title page-title" data-split-title>Catalogue informatif</h1>
      <p class="lead reveal">Les familles de produits proposées à la pharmacie : cosmétiques et consommables médicaux.</p>
    </div>
  </section>
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane">
    <div class="container">
      <a href="{{ route('home') }}" data-transition>Accueil</a>
      <span aria-hidden="true">/</span>
      <span>Rubriques</span>
    </div>
  </nav>
  <section class="section section-tight">
    <div class="container">
      <div class="section-heading">
        <div>
          <span class="eyebrow">Catégories</span>
          <h2>Parcourir les rubriques</h2>
          <p>Pour connaître la disponibilité d’un produit, demandez conseil à l’équipe.</p>
        </div>
      </div>
      <div class="card-grid two">
        <article class="surface-card reveal">
          <span class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/><path d="M5 19c2-4 6-7 11-10"/></svg></span>
          <h3>Cosmétiques</h3>
          <p>La pharmacie propose des produits cosmétiques et de soins pour le visage, le corps et les cheveux. Voici quelques exemples :</p>
          @if ($cosmetiques->isEmpty())
            <p>Aucun produit n’est actuellement affiché dans cette catégorie.</p>
          @else
            <ul class="check-list" style="margin:12px 0;padding-left:1.2em;display:grid;gap:10px">
              @foreach ($cosmetiques as $produit)
                <li>
                  <strong>{{ $produit->nom }}</strong>
                  @if ($produit->format && ! str_contains(mb_strtolower($produit->nom), mb_strtolower($produit->format)))
                    <span> — {{ $produit->format }}</span>
                  @endif
                  @if ($produit->description)
                    <br><span>{{ $produit->description }}</span>
                  @endif
                  <br>
                  <span>{{ $produit->prix_fcfa === null ? 'Prix en pharmacie' : number_format($produit->prix_fcfa, 0, ',', ' ').' FCFA' }}</span>
                  @if ($produit->prix_fcfa !== null)
                    <span class="small muted"> — prix indicatif, à confirmer en pharmacie</span>
                  @endif
                </li>
              @endforeach
            </ul>
          @endif
          <p>Cette liste n’est pas complète.</p>
          <img src="{{ asset('assets/images/catalogue/cosmetiques-vitrine.jpg') }}" alt="Vitrine de la pharmacie remplie de produits" loading="lazy" style="width:100%;height:auto;border-radius:14px;margin-bottom:14px">
        </article>
        <article class="surface-card reveal">
          <span class="card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/><path d="M5 19c2-4 6-7 11-10"/></svg></span>
          <h3>Consommables médicaux stériles et non stériles</h3>
          <p>La pharmacie dispose d’un large choix de consommables médicaux, stériles et non stériles. Voici quelques exemples :</p>
          @if ($consommables->isEmpty())
            <p>Aucun produit n’est actuellement affiché dans cette catégorie.</p>
          @else
            <ul class="check-list" style="margin:12px 0;padding-left:1.2em;display:grid;gap:10px">
              @foreach ($consommables as $produit)
                <li>
                  <strong>{{ $produit->nom }}</strong>
                  @if ($produit->format && ! str_contains(mb_strtolower($produit->nom), mb_strtolower($produit->format)))
                    <span> — {{ $produit->format }}</span>
                  @endif
                  @if ($produit->description)
                    <br><span>{{ $produit->description }}</span>
                  @endif
                  <br>
                  <span>{{ $produit->prix_fcfa === null ? 'Prix en pharmacie' : number_format($produit->prix_fcfa, 0, ',', ' ').' FCFA' }}</span>
                  @if ($produit->prix_fcfa !== null)
                    <span class="small muted"> — prix indicatif, à confirmer en pharmacie</span>
                  @endif
                </li>
              @endforeach
            </ul>
          @endif
          <p>Cette liste n’est pas complète. La disponibilité d’un produit peut varier : contactez l’équipe ou passez à la pharmacie pour obtenir un renseignement.</p>
          <img src="{{ asset('assets/images/catalogue/consommables-medicaux.jpg') }}" alt="Consommables médicaux" loading="lazy" style="width:100%;height:auto;border-radius:14px;margin-bottom:14px">
        </article>
      </div>
      <div class="content-copy reveal" style="margin-top:24px">
        <p>Pour savoir si un produit précis est disponible, venez nous voir à la pharmacie en indiquant ce dont vous avez besoin : notre équipe vous répondra et vous conseillera.</p>
        <a class="button" href="{{ route('contact') }}" data-transition>Coordonnées &amp; itinéraire</a>
      </div>
    </div>
  </section>
  <section class="section section-tight">
    <div class="container">
      <div class="notice">
        <span class="notice-icon" aria-hidden="true">i</span>
        <p>Aucun médicament n’est vendu à distance. Pour toute question, adressez-vous directement à la pharmacie.</p>
      </div>
    </div>
  </section>
</main>
@endsection
