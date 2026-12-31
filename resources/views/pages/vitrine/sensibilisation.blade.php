@extends('layouts.app')

@section('title', 'Sensibilisation · Pharmacie du Plateau')
@section('description', 'Des ressources d’information générale à lire avec discernement — elles ne constituent ni un diagnostic ni une prescription.')

@section('content')
@php
  $imagesPublications = [
    'bien-sinformer-avant-une-consultation' => 'assets/images/au%20comptoire.jpg',
    'reconnaitre-et-signaler-un-effet-indesirable' => 'assets/images/sensibilisation-au-comptoire.jpg',
    'rapporter-les-medicaments-perimes-ou-inutilises' => 'assets/images/au%20comptoire%202.jpg',
    'adopter-les-bons-reflexes-avec-ses-medicaments' => 'assets/images/La%20pharmacienne.png',
  ];
@endphp
<main id="main-content" data-page="sensibilisation">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/pharmacie/facade-enseigne.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Prévention générale</span>
      <h1 class="display-title page-title" data-split-title>Sensibilisation</h1>
      <p class="lead reveal">Des ressources d’information générale à lire avec discernement — elles ne constituent ni un diagnostic ni une prescription.</p>
    </div>
  </section>

  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane">
    <div class="container">
      <a href="{{ route('home') }}" data-transition>Accueil</a>
      <span aria-hidden="true">/</span>
      <span>Prévention générale</span>
    </div>
  </nav>

  <section class="section">
    <div class="container">
      <div class="notice notice-warning">
        <span class="notice-icon" aria-hidden="true">i</span>
        <p>Les contenus de cette rubrique relèvent de la prévention générale. Ils ne remplacent pas une consultation et ne constituent ni diagnostic ni prescription.</p>
      </div>

      <div class="section-heading" style="margin-top:42px">
        <div>
          <span class="eyebrow">À lire</span>
          <h2>Articles de sensibilisation</h2>
          <p>Des conseils de prévention rédigés pour le grand public.</p>
        </div>
      </div>

      <div class="card-grid two">
        @forelse ($publications as $publication)
          <article class="surface-card reveal" data-tilt>
            @include('pages.vitrine.partials.publication-media', [
              'publication' => $publication,
              'mediaClass' => 'card-image',
              'legacyImage' => $imagesPublications[$publication->slug] ?? null,
            ])
            <h3><a href="{{ route('publication.show', $publication->slug) }}" data-transition data-cursor-label>{{ $publication->titre }}</a></h3>
            <p>{{ $publication->resume }}</p>
            <a class="card-footer" href="{{ route('publication.show', $publication->slug) }}" data-transition><span>Lire l’article</span></a>
          </article>
        @empty
          <p>Aucun article de sensibilisation n’est publié pour le moment.</p>
        @endforelse
      </div>

      @if ($publications->hasPages())
        <div class="section-tight">{{ $publications->links() }}</div>
      @endif
    </div>
  </section>
</main>
@endsection
