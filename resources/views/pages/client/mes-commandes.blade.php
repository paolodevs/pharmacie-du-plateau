@extends('layouts.app')

@section('title', 'Mes commandes · Pharmacie du Plateau')
@section('description', 'Commande de miel : retrait, paiement et suivi. Aucun médicament ne peut être commandé en ligne.')

@section('content')
<main id="main-content" data-page="mes-commandes">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('espace-client') }}" data-transition>Espace client</a>
        <span aria-hidden="true">/</span>
        <span>Mes commandes</span>
      </div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Mes commandes</h1>
      <p class="lead reveal">Vos commandes de miel apparaîtront ici. Aucun médicament ne peut être commandé en ligne.</p>
    </div>
  </section>
  <section class="section">
    <div class="narrow content-copy">
      <h2>Commander du miel</h2>
      <p>Le miel est un produit de saison. Pour commander ou précommander en fin de saison, appelez le 01 95 13 25 30 ou passez à la pharmacie. Le retrait se fait à la pharmacie ; pour une livraison, renseignez-vous auprès de la pharmacie sur les zones et les frais.</p>
      <p><a class="button button-small" href="{{ route('miel') }}" data-transition>Voir le miel</a></p>

      <h2>Modes de paiement</h2>
      <p>Espèces, MTN, Moov et Celtiis. Le chèque est accepté pour les cliniques.</p>

      <h2>Les étapes d’une commande</h2>
      <div class="timeline">
        <div class="timeline-item">
          <span class="timeline-marker" aria-hidden="true"></span>
          <div><strong>Reçue</strong></div>
        </div>
        <div class="timeline-item">
          <span class="timeline-marker" aria-hidden="true"></span>
          <div><strong>En cours de traitement</strong></div>
        </div>
        <div class="timeline-item">
          <span class="timeline-marker" aria-hidden="true"></span>
          <div><strong>Validée</strong></div>
        </div>
        <div class="timeline-item">
          <span class="timeline-marker" aria-hidden="true"></span>
          <div><strong>Disponible au retrait</strong></div>
        </div>
      </div>
    </div>
  </section>
</main>
@endsection