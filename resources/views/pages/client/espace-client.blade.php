@extends('layouts.app')

@section('title', 'Mon espace · Pharmacie du Plateau')
@section('description', 'Retrouvez vos commandes, vos demandes, votre messagerie et votre profil.')

@section('content')
@verbatim
<main id="main-content" data-page="espace-client">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a @endverbatim href="{{ route('home') }}"@verbatim data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <span>Espace client</span>
      </div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Mon espace</h1>
      <p class="lead reveal">Retrouvez vos commandes, vos demandes, votre messagerie et votre profil.</p>
    </div>
  </section>
  <section class="section">
    <div class="container">
      <div class="dashboard-top" style="margin-top:25px">
        <div>
          <span class="eyebrow">Bienvenue</span>
@endverbatim
          <h2 style="margin:10px 0">Bonjour, {{ auth()->user()->name }}</h2>
          <p class="muted">Compte : {{ auth()->user()->email }}</p>
@verbatim
        </div>
        
      </div>
      <div class="card-grid four">
        <a class="surface-card reveal" @endverbatim href="{{ route('mes-commandes') }}"@verbatim data-transition data-tilt data-cursor-label>
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/>
              <path d="M5 19c2-4 6-7 11-10"/>
            </svg>
          </span>
          <h3>Mes commandes</h3>
          <p>Suivez vos commandes de miel, de la réception au retrait.</p>
          <span class="card-footer"><span>Voir mes commandes</span></span>
        </a>
        <a class="surface-card reveal" @endverbatim href="{{ route('mes-demandes') }}"@verbatim data-transition data-tilt data-cursor-label>
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/>
              <path d="M5 19c2-4 6-7 11-10"/>
            </svg>
          </span>
          <h3>Mes demandes</h3>
          <p>Comment adresser une demande à la pharmacie.</p>
          <span class="card-footer"><span>Voir comment faire</span></span>
        </a>
        <a class="surface-card reveal" @endverbatim href="{{ route('messagerie') }}"@verbatim data-transition data-tilt data-cursor-label>
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/>
              <path d="M5 19c2-4 6-7 11-10"/>
            </svg>
          </span>
          <h3>Messagerie</h3>
          <p>Comment joindre la pharmacie pour une question pratique..</p>
          <span class="card-footer"><span>Contacter la pharmacie</span></span>
        </a>
        <a class="surface-card reveal" @endverbatim href="{{ route('profil') }}"@verbatim data-transition data-tilt data-cursor-label>
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/>
              <path d="M5 19c2-4 6-7 11-10"/>
            </svg>
          </span>
          <h3>Mon profil</h3>
          <p>Consultez et mettez à jour vos informations de compte.</p>
          <span class="card-footer"><span>Voir mon profil</span></span>
        </a>
      </div>
      <div class="notice notice-danger" style="margin-top:22px">
        <span class="notice-icon" aria-hidden="true">!</span>
        <p>En cas d’urgence médicale, n’utilisez pas la messagerie du site : appelez les services d’urgence ou rendez-vous au centre de santé le plus proche. Pour une question non urgente, appelez la pharmacie au 01 64 05 04 05 / 01 95 13 25 30 ; les réponses du site ne sont pas immédiates. </p>
      </div>
    </div>
  </section>
</main>
@endverbatim
@endsection