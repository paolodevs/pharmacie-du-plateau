@extends('layouts.app')

@section('title', 'Confidentialité & données · Pharmacie du Plateau')
@section('description', 'Quelles données la Pharmacie du Plateau enregistre lorsque vous créez un compte, pourquoi, et comment exercer vos droits.')

@section('content')
@verbatim
<main id="main-content" data-page="confidentialite">
  <section class="page-hero" style="--page-hero-image: url('/assets/images/pharmacie/facade-enseigne.jpg')">
    <div class="container">
      <span class="eyebrow reveal">Vie privée</span>
      <h1 class="display-title page-title" data-split-title>Confidentialité & données</h1>
      <p class="lead reveal">Nous enregistrons les informations nécessaires à la gestion de votre compte et de vos demandes. L’envoi d’une ordonnance reste facultatif.</p>
    </div>
  </section>
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a @endverbatim href="{{ route('home') }}"@verbatim data-transition>Accueil</a><span aria-hidden="true">/</span><span>Vie privée</span></div></nav>

  <section class="section">
    <div class="narrow content-copy">
      <h2>Responsable du site</h2>
      <p>Le site est exploité par la Pharmacie du Plateau, à Parakou (Bénin). La responsable est ALOU Silfatou, pharmacienne. Pour toute question sur vos données, contactez la pharmacie au 01 64 05 04 05 ou directement au comptoir..</p>

      <h2>Données enregistrées lors de la création d’un compte</h2>
      <p>Lorsque vous créez un compte client, nous enregistrons votre nom, votre adresse e-mail, votre mot de passe et la date à laquelle vous avez accepté cette politique et les conditions d’utilisation. Le mot de passe est conservé sous forme chiffrée : personne, y compris l’équipe de la pharmacie, ne peut le lire. Le site enregistre aussi le type de compte (client) et les dates de création et de modification du compte.</p>
      <p>Ces données servent uniquement à vous identifier, à protéger l’accès à votre espace et à vous contacter au sujet de votre compte. Elles ne sont ni vendues ni utilisées pour de la publicité.</p>

      <h2>Données de santé et ordonnances</h2>
      <p>Lors d’une demande adressée à la pharmacie, vous pouvez joindre une ordonnance si cela est nécessaire ; cette pièce jointe est facultative. Vous pouvez également décrire les produits recherchés dans le formulaire sans joindre de document. Évitez de communiquer dans les messages toute autre information médicale qui n’est pas nécessaire à votre demande. Aucun médicament n’est vendu à distance et le site ne permet ni paiement en ligne ni livraison de médicaments. Pour toute question de santé, adressez-vous directement à la pharmacie.</p>

      <h2>Cookies et stockage dans votre navigateur</h2>
      <p>Le site utilise uniquement des éléments techniques indispensables ou de confort :</p>
      <ul>
        <li>un cookie de session, qui vous garde connecté pendant votre visite ;</li>
        <li>un cookie « se souvenir de moi », déposé seulement si vous cochez la case à la connexion ;</li>
        <li>un cookie de sécurité qui protège les formulaires contre les envois frauduleux ;</li>
        <li>le stockage local de votre navigateur, qui retient votre préférence d’affichage (thème clair ou sombre).</li>
      </ul>
      <p>Aucun cookie publicitaire ni outil de suivi n’est utilisé.</p>

      <h2>Sécurité de la connexion</h2>
      <p>Pour empêcher les tentatives de piratage, le nombre d’essais de connexion est limité à cinq par minute. À cette fin, le site garde temporairement une trace de l’adresse e-mail saisie et de l’adresse IP de l’appareil.</p>

      <h2>Durée de conservation</h2>
      <p>Les données de votre compte sont conservées tant que le compte existe. Vous pouvez supprimer vous-même votre compte à tout moment, depuis la page « Mon profil » : vous ne pourrez alors plus vous connecter.</p>
      <p>Pour la sécurité et la traçabilité de la pharmacie (par exemple en cas de litige sur une commande ou une demande), votre nom, votre adresse e-mail et l’historique de vos commandes et demandes sont conservés à l’écart pendant une durée limitée après la suppression du compte. Cette durée est de [à confirmer par la pharmacie] ans. Ces informations ne servent plus à vous connecter et ne sont consultées que si cela est nécessaire. Passé ce délai, votre nom et votre adresse e-mail sont effacés de ces archives. Vous pouvez ensuite créer un nouveau compte avec la même adresse e-mail.</p>

      <h2>Vos droits</h2>
      <p>Vous pouvez modifier votre nom et votre adresse e-mail et supprimer votre compte depuis « Mon profil ». Pour toute autre demande (consulter ou faire corriger les données conservées), adressez-vous à la pharmacie, par téléphone au 01 64 05 04 05 (numéro principal) ou au 01 95 13 25 30, en vous identifiant. Nous répondrons dans un délai raisonnable.</p>

      <h2>Évolutions de cette page</h2>
      <p>Cette page est mise à jour lorsque le site enregistre de nouvelles données. Dernière mise à jour : [à confirmer].</p>
    </div>
  </section>
</main>
@endverbatim
@endsection