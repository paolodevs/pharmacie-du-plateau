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
<<<<<<< Updated upstream
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><a href="{{ route('sensibilisation') }}" data-transition>Sensibilisation</a><span aria-hidden="true">/</span><span>Article de prévention</span></div></nav>
=======
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a href="/" data-transition>Accueil</a><span aria-hidden="true">/</span><a href="/sensibilisation" data-transition>Sensibilisation</a><span aria-hidden="true">/</span><span>Article de prévention</span></div></nav>
>>>>>>> Stashed changes
  <section class="section">
    <div class="container article-prevention-layout">
      <div class="article-prevention-main">
        <div class="notice notice-warning" style="margin:0 0 28px">
          <span class="notice-icon" aria-hidden="true">i</span>
          <p>Article d’information générale. Il ne fournit ni diagnostic ni prescription et ne remplace pas un avis professionnel.</p>
        </div>
        <article class="article-body content-copy">
          <section class="prevention-section" id="bien-s-informer">
            <img class="prevention-image" src="/assets/images/au%20comptoire.jpg" alt="Échange entre une personne et une pharmacienne au comptoir" loading="lazy">
            <h2>Bien s’informer avant une consultation</h2>
            <p>Avant un échange avec un professionnel de santé, notez les questions que vous souhaitez poser et les points que vous voulez éclaircir. Décrivez vos préoccupations avec vos propres mots et signalez les informations que le professionnel vous demande de partager.</p>
            <p>Privilégiez les sources officielles et les conseils d’un professionnel qualifié. Les informations générales trouvées en ligne ne tiennent pas nécessairement compte de votre situation personnelle.</p>
          </section>

          <section class="prevention-section" id="signaler-effet-indesirable">
            <h2>Reconnaître et signaler un effet indésirable</h2>
            <img class="prevention-image" src="/assets/images/sensibilisation-au-comptoire.jpg" alt="Affiche de sensibilisation au signalement des effets indésirables en pharmacie" loading="lazy">
            <p>Un signe inhabituel peut apparaître après l’utilisation d’un médicament ou d’un autre produit de santé. Il n’est pas toujours causé par le produit, mais il est utile de le signaler à un professionnel afin qu’il puisse vous orienter.</p>
            <p>Notez le nom du produit, la dose, le moment de son utilisation et les symptômes observés. En cas de réaction grave ou soudaine — difficulté à respirer, gonflement du visage ou de la gorge, malaise important — demandez immédiatement une aide médicale d’urgence. Pour tout autre effet, sollicitez rapidement l’avis d’un professionnel et ne modifiez pas un traitement prescrit sans avis médical.</p>
          </section>

          <section class="prevention-section" id="medicaments-inutilises">
            <h2>Rapporter les médicaments périmés ou inutilisés</h2>
            <img class="prevention-image" src="/assets/images/au%20comptoire%202.jpg" alt="Conseil pharmaceutique au comptoir de la pharmacie" loading="lazy">
            <p>Ne prenez pas un médicament périmé, détérioré ou dont l’emballage a changé. Ne le donnez pas à une autre personne et ne le jetez pas dans les toilettes ou l’évier.</p>
            <p>Demandez à votre pharmacie quelles modalités de collecte sont disponibles dans votre région. Gardez si possible les produits dans leur emballage d’origine et hors de portée des enfants, en attendant de les rapporter.</p>
          </section>

          <section class="prevention-section" id="bons-reflexes">
            <h2>Adopter les bons réflexes avec ses médicaments</h2>
            <img class="prevention-image" src="/assets/images/La%20pharmacienne.jpg" alt="Pharmacienne préparant une consultation" loading="lazy">
            <p>Lisez les instructions qui accompagnent votre traitement et respectez les indications données par le professionnel de santé. En cas de doute sur la dose, l’horaire ou la façon de prendre un médicament, demandez conseil avant de modifier vos habitudes.</p>
            <p>Conservez les médicaments dans leur emballage, selon les conditions indiquées, et hors de portée des enfants. N’utilisez pas le traitement d’une autre personne et vérifiez régulièrement les dates de péremption.</p>
          </section>
        </article>
        <a class="button button-secondary" href="/sensibilisation" data-transition>Retour à la sensibilisation</a>
      </div>
<<<<<<< Updated upstream
      <article class="article-body content-copy">
        <h2>Préparer ses questions</h2>
        <p>Avant un échange avec un professionnel de santé, noter ses questions peut aider à présenter clairement ce que l’on souhaite comprendre. Décrivez vos préoccupations avec vos propres mots et signalez les informations que le professionnel vous demande de partager.</p>
        <h2>Privilégier une source adaptée</h2>
        <p>Les conseils généraux trouvés en ligne ne tiennent pas nécessairement compte de votre situation. Pour une question qui concerne votre santé ou celle d’un proche, adressez-vous à un professionnel qualifié.</p>
        <h2>En cas de situation urgente</h2>
        <p>Cette page n’est pas un service d’urgence. Appelez les services d’urgence ou rendez-vous au centre de santé le plus proche.</p>
        <a class="button button-secondary" href="{{ route('sensibilisation') }}" data-transition>Retour à la sensibilisation</a>
      </article>
=======

      <aside class="article-related" aria-labelledby="article-related-title">
        <h2 id="article-related-title">Articles similaires</h2>
        <ul class="article-related-list">
          <li><a class="article-related-link" href="#signaler-effet-indesirable" data-transition><img src="/assets/images/sensibilisation-au-comptoire.jpg" alt="" loading="lazy"><span>Signaler un effet indésirable</span></a></li>
          <li><a class="article-related-link" href="#medicaments-inutilises" data-transition><img src="/assets/images/au%20comptoire%202.jpg" alt="" loading="lazy"><span>Que faire des médicaments inutilisés ?</span></a></li>
          <li><a class="article-related-link" href="#bons-reflexes" data-transition><img src="/assets/images/La%20pharmacienne.jpg" alt="" loading="lazy"><span>Les bons réflexes au quotidien</span></a></li>
        </ul>
      </aside>
>>>>>>> Stashed changes
    </div>
  </section>
</main>
@endsection