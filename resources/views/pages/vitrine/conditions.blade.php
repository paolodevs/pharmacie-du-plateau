@extends('layouts.app')

@section('title', 'Conditions d’utilisation · Pharmacie du Plateau')
@section('description', 'Les règles d’utilisation du site et des comptes clients de la Pharmacie du Plateau.')

@section('content')
<main id="main-content" data-page="conditions">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Conditions d’utilisation</span></div>
      <span class="eyebrow reveal">Informations juridiques</span>
      <h1 class="display-title page-title" data-split-title>Conditions d’utilisation</h1>
      <p class="lead reveal">Les règles simples qui s’appliquent à l’utilisation du site et de votre compte client.</p>
    </div>
  </section>

  <section class="section">
    <div class="narrow content-copy">
      <div class="notice notice-warning" role="note"><span class="notice-icon">!</span><p>Texte provisoire : à relire et à faire valider par la pharmacienne avant la mise en ligne. Les passages entre crochets sont à compléter.</p></div>

      <h2>Qui sommes-nous</h2>
      <p>Ce site est exploité par la Pharmacie du Plateau, à Parakou (Bénin). Pour toute question : 01 95 13 25 30.</p>

      <h2>Votre compte client</h2>
      <p>Vous créez vous-même votre compte, avec des informations exactes. Vous êtes responsable de la confidentialité de votre mot de passe et des actions faites depuis votre compte. Vous pouvez modifier vos informations et supprimer votre compte à tout moment depuis la page « Mon profil ».</p>

      <h2>Utilisation correcte du site</h2>
      <p>Vous vous engagez à ne pas usurper l’identité d’une autre personne, à ne pas envoyer de contenu injurieux ou frauduleux, à ne pas chercher à perturber le fonctionnement du site, et à ne pas saisir d’information de santé dans les champs libres. La pharmacie peut suspendre un compte en cas d’abus.</p>

      <h2>Suppression du compte et conservation des informations</h2>
      <p>Lorsque vous supprimez votre compte, vous ne pouvez plus vous connecter. Votre nom, votre adresse e-mail et l’historique de vos commandes et demandes sont toutefois conservés à l’écart pendant [durée à confirmer] ans, pour la sécurité et la traçabilité de la pharmacie, puis effacés. Les détails figurent dans la <a href="{{ route('confidentialite') }}" data-transition>politique de confidentialité</a>.</p>

      <h2>Santé et médicaments</h2>
      <p>Les informations du site ne remplacent pas l’avis d’un professionnel de santé. Pour toute question sur un traitement, adressez-vous à la pharmacie.</p>

      <h2>Responsabilité</h2>
      <p>La pharmacie s’efforce de maintenir le site accessible et à jour, sans pouvoir garantir une disponibilité permanente. [Clause de responsabilité à compléter.]</p>

      <h2>Modification de ces conditions</h2>
      <p>Ces conditions peuvent évoluer. La date de la dernière mise à jour figure ci-dessous. Dernière mise à jour : [à confirmer].</p>
    </div>
  </section>
</main>
@endsection
