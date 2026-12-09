@extends('layouts.app')

@section('title', 'Bien s’informer avant une consultation · Pharmacie du Plateau')
@section('description', 'Quelques repères généraux pour préparer un échange avec un professionnel de santé.')

@section('content')
<main id="main-content" data-page="article-prevention">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/pharmacie/facade-vue-large.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Prévention générale</span>
      <h1 class="display-title page-title" data-split-title>Bien s’informer avant une consultation</h1>
      <p class="lead reveal">Quelques repères généraux pour préparer un échange avec un professionnel de santé.</p>
    </div>
  </section>
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><a href="{{ route('sensibilisation') }}" data-transition>Sensibilisation</a><span aria-hidden="true">/</span><span>Article de prévention</span></div></nav>
  <section class="section">
    <div class="narrow">
      <div class="notice notice-warning" style="margin:24px 0">
        <span class="notice-icon" aria-hidden="true">i</span>
        <p>Article d’information générale. Il ne fournit ni diagnostic ni prescription et ne remplace pas un avis professionnel.</p>
      </div>
      <article class="article-body content-copy">
        <h2>Préparer ses questions</h2>
        <p>Avant un échange avec un professionnel de santé, noter ses questions peut aider à présenter clairement ce que l’on souhaite comprendre. Décrivez vos préoccupations avec vos propres mots et signalez les informations que le professionnel vous demande de partager.</p>
        <h2>Privilégier une source adaptée</h2>
        <p>Les conseils généraux trouvés en ligne ne tiennent pas nécessairement compte de votre situation. Pour une question qui concerne votre santé ou celle d’un proche, adressez-vous à un professionnel qualifié.</p>
        <h2>En cas de situation urgente</h2>
        <p>Cette page n’est pas un service d’urgence. Appelez les services d’urgence ou rendez-vous au centre de santé le plus proche.</p>
        <a class="button button-secondary" href="{{ route('sensibilisation') }}" data-transition>Retour à la sensibilisation</a>
      </article>
    </div>
  </section>
</main>
@endsection