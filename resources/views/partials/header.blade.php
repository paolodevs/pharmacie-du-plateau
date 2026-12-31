<header class="site-header">
  <div class="header-inner">
    <a class="brand" href="{{ route('home') }}" data-transition aria-label="Pharmacie du Plateau, accueil">
      <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M9 2.8h6v6.1h6.1v6.2H15v6.1H9v-6.1H2.9V8.9H9V2.8Z" fill="currentColor"/><path d="M17.8 4.5c1.9.2 2.8 1.1 3 3" stroke="#f58220" stroke-width="1.2" stroke-linecap="round"/></svg></span><span class="brand-copy"><span class="brand-name">Pharmacie du Plateau</span><span class="brand-country">Bénin · proximité &amp; soin</span></span>
    </a>
    <nav class="site-nav" aria-label="Navigation principale">
      <a href="{{ route('home') }}" data-transition>Accueil</a>
      <a href="{{ route('presentation') }}" data-transition>La pharmacie</a>
      <a href="{{ route('horaires') }}" data-transition>Horaires</a>
      <a href="{{ route('catalogue') }}" data-transition>Catalogue</a>
      <a href="{{ route('miel') }}" data-transition>Miel</a>
      <a href="{{ route('sensibilisation') }}" data-transition>Sensibilisation</a>
      <a href="{{ route('contact') }}" data-transition>Contact</a>
    </nav>
    <div class="header-actions">
      @guest
      <a class="button button-small header-cta" href="{{ route('login') }}" data-transition data-magnetic>Connexion</a>
      @endguest
      @auth
      <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="account-navigation" aria-label="Ouvrir le menu du compte"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
      @endauth
      <button class="theme-toggle" type="button" data-theme-toggle aria-label="Basculer le thème clair ou sombre" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/></svg></button>
    </div>
@auth
    <nav class="account-nav" id="account-navigation" data-main-nav aria-label="Menu du compte">
      @if (auth()->user()->estPersonnel())
        <span class="account-nav-heading">Espace professionnel</span>
        <a href="{{ route('mon-planning') }}" data-transition>Mon planning</a>
        @if (auth()->user()->aPermission('demandes.repondre'))
          <a href="{{ route('file-pro') }}" data-transition>Demandes professionnelles</a>
          <a href="{{ route('messagerie-pro') }}" data-transition>Messagerie <span class="badge" data-messagerie-count hidden></span></a>
        @endif
        @if (auth()->user()->aPermission('catalogue.gerer'))
          <a href="{{ route('admin-commandes-miel') }}" data-transition>Commandes de miel</a>
        @endif
      @else
        <span class="account-nav-heading">Espace client</span>
        <a href="{{ route('espace-client') }}" data-transition>Mon espace</a>
        <a href="{{ route('mes-commandes') }}" data-transition>Mes commandes</a>
        <a href="{{ route('messagerie') }}" data-transition>Messagerie <span class="badge" data-messagerie-count hidden></span></a>
        <a href="{{ route('profil') }}" data-transition>Mon profil</a>
      @endif
  @if (auth()->user()->accueilGestion())
      <a href="{{ route(auth()->user()->accueilGestion()) }}" data-transition>Gestion</a>
  @endif
      <a class="account-nav-action" href="{{ route('password.edit') }}" data-transition>Modifier mon mot de passe</a>
      <form class="account-nav-form" method="POST" action="{{ route('logout') }}">@csrf<button class="button button-small" type="submit">Déconnexion</button></form>
    </nav>
@endauth
  </div>
</header>