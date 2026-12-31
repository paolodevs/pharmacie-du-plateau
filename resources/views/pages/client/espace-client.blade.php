@extends('layouts.app')

@section('title', 'Mon espace · Pharmacie du Plateau')
@section('description', 'Consultez les informations pratiques, faites une demande et gérez votre profil.')

@section('content')
@verbatim
<main id="main-content" data-page="espace-client">
  <section class="section">
    <div class="container">
@endverbatim
      @if (session('status'))
        <div class="notice" style="margin-bottom:20px" role="status"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
      @endif
@verbatim
      <div class="dashboard-top" style="margin-top:25px">
        <div>
          <span class="eyebrow">Bienvenue</span>
@endverbatim
          <h2 style="margin:10px 0">Bonjour, {{ auth()->user()->name }}</h2>
          <p class="muted">Compte : {{ auth()->user()->email }}</p>
@verbatim
        </div>
        
      </div>
      <div class="card-grid two" style="margin-top:22px">
        <a class="surface-card reveal" @endverbatim href="{{ route('mes-commandes') }}"@verbatim data-transition data-tilt data-cursor-label>
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M6 3h12v18H6z"/>
              <path d="M9 7h6M9 11h6M9 15h4"/>
            </svg>
          </span>
          <h3>Mes commandes</h3>
          <p>Les commandes en ligne ne sont pas disponibles. Consultez les informations pratiques.</p>
          <span class="card-footer"><span>Informations sur les commandes</span></span>
        </a>
        <a class="surface-card reveal" @endverbatim href="{{ route('mes-demandes') }}"@verbatim data-transition data-tilt data-cursor-label>
          <span class="card-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 4c-9 0-15 4-15 11a5 5 0 0 0 5 5c7 0 11-6 10-16Z"/>
              <path d="M5 19c2-4 6-7 11-10"/>
            </svg>
          </span>
          <h3>Mes demandes</h3>
          <p>Envoyez une demande à la pharmacie et consultez vos demandes envoyées.</p>
          <span class="card-footer"><span>Voir mes demandes</span></span>
        </a>
      </div>
      <div class="notice notice-danger" style="margin-top:22px">
        <span class="notice-icon" aria-hidden="true">!</span>
        <p>En cas d’urgence médicale, appelez les services d’urgence ou rendez-vous au centre de santé le plus proche. Pour une question pratique, appelez la pharmacie au 01 64 05 04 05 / 01 95 13 25 30.</p>
      </div>
    </div>
  </section>
</main>
@endverbatim
@endsection