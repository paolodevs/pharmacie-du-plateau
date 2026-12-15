@extends('layouts.app')

@section('title', $publication->titre.' · Pharmacie du Plateau')
@section('description', $publication->resume)

@section('content')
@php
  $imagesPublications = [
    'bien-sinformer-avant-une-consultation' => 'assets/images/au%20comptoire.jpg',
    'reconnaitre-et-signaler-un-effet-indesirable' => 'assets/images/sensibilisation-au-comptoire.jpg',
    'rapporter-les-medicaments-perimes-ou-inutilises' => 'assets/images/au%20comptoire%202.jpg',
    'adopter-les-bons-reflexes-avec-ses-medicaments' => 'assets/images/La%20pharmacienne.jpg',
  ];
  $imagePublication = $imagesPublications[$publication->slug] ?? 'assets/images/pharmacie/facade-vue-large.jpg';
@endphp
<main id="main-content" data-page="article-prevention">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/pharmacie/facade-vue-large.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Prévention générale</span>
      <h1 class="display-title page-title" data-split-title>{{ $publication->titre }}</h1>
      <p class="lead reveal">{{ $publication->resume }}</p>
    </div>
  </section>
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane">
    <div class="container">
      <a href="{{ route('home') }}" data-transition>Accueil</a>
      <span aria-hidden="true">/</span>
      <a href="{{ route('sensibilisation') }}" data-transition>Sensibilisation</a>
      <span aria-hidden="true">/</span>
      <span>{{ $publication->titre }}</span>
    </div>
  </nav>
  <section class="section">
    <div class="container article-prevention-layout">
      <div class="article-prevention-main">
        <div class="notice notice-warning" style="margin:0 0 28px">
          <span class="notice-icon" aria-hidden="true">i</span>
          <p>Article d’information générale. Il ne fournit ni diagnostic ni prescription et ne remplace pas un avis professionnel.</p>
        </div>
        <article class="article-body content-copy">
          <img class="prevention-image" src="{{ asset($imagePublication) }}" alt="{{ $publication->titre }}" loading="lazy">
          @foreach (preg_split('/\R\s*\R/u', trim($publication->contenu)) ?: [] as $paragraphe)
            @if (trim($paragraphe) !== '')
              <p>{{ trim($paragraphe) }}</p>
            @endif
          @endforeach
        </article>
        <a class="button button-secondary" href="{{ route('sensibilisation') }}" data-transition>Retour à la sensibilisation</a>
      </div>
      @if ($publicationsSimilaires->isNotEmpty())
        <aside class="article-related" aria-labelledby="article-related-title">
          <h2 id="article-related-title">Articles similaires</h2>
          <ul class="article-related-list">
            @foreach ($publicationsSimilaires as $publicationSimilaire)
              @php($imageSimilaire = $imagesPublications[$publicationSimilaire->slug] ?? 'assets/images/pharmacie/facade-vue-large.jpg')
              <li>
                <a class="article-related-link" href="{{ route('publication.show', $publicationSimilaire->slug) }}" data-transition>
                  <img src="{{ asset($imageSimilaire) }}" alt="" loading="lazy">
                  <span>{{ $publicationSimilaire->titre }}</span>
                </a>
              </li>
            @endforeach
          </ul>
        </aside>
      @endif
    </div>
  </section>
</main>
@endsection
