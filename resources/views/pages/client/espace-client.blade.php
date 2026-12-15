@extends('layouts.app')

@section('title', 'Mon espace · Pharmacie du Plateau')
@section('description', 'Consultez les informations pratiques, faites une demande et gérez votre profil.')

@section('content')
@verbatim
<main id="main-content" data-page="espace-client">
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
      <div class="notice notice-danger" style="margin-top:22px">
        <span class="notice-icon" aria-hidden="true">!</span>
        <p>En cas d’urgence médicale, appelez les services d’urgence ou rendez-vous au centre de santé le plus proche. Pour une question pratique, appelez la pharmacie au 01 64 05 04 05 / 01 95 13 25 30.</p>
      </div>
    </div>
  </section>
</main>
@endverbatim
@endsection