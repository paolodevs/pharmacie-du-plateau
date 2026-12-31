@php
    /* Menu de gestion. La page active est reconnue à partir de l'URL (/admin, /admin-planning…). */
    $adminNav = [
        'Pilotage' => [
            ['admin', 'Tableau de bord', 'M4 20V10M10 20V4M16 20v-7M22 20H2', 'admin'],
        ],
        'Équipe' => [
            ['mon-planning', 'Mon planning', 'M9 11l3 3 8-8M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h9', 'personnel'],
            ['planning-equipe', 'Planning de l’équipe', 'M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM21 20v-1a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8', 'equipe'],
        ],
        'Relations clients' => [
            ['messagerie-pro', 'Messagerie', 'M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8A8.5 8.5 0 0 1 8.7 3.9a8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z', 'demandes.repondre'],
        ],
        'Contenus' => [
            ['admin-planning', 'Horaires & gardes', 'M3.5 10h17M8 3v4M16 3v4M5.5 5h13a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z', 'horaires.gerer'],
            ['admin-publications', 'Publications', 'M7 8h10M7 12h10M7 16h6M5 4h14a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z', 'publications.gerer'],
            ['admin-catalogue', 'Miel & catalogue', 'M21 8 12 3 3 8v8l9 5 9-5V8ZM3 8l9 5 9-5M12 13v8', 'catalogue.gerer'],
            ['admin-commandes-miel', 'Commandes de miel', 'M6 3h12l2 5H4l2-5ZM4 8v12h16V8M9 12h6', 'catalogue.gerer'],
        ],
        'Accès et traçabilité' => [
            ['admin-clients', 'Clients', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0', 'admin'],
            ['admin-comptes', 'Comptes professionnels', 'M9 11.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6 6 0 0 1 3.5 6', 'admin'],
            ['admin-postes', 'Postes', 'M4 7h16M4 12h10M4 17h7M17 15l2 2 3-4', 'admin'],
            ['journal-actions', 'Journal d’actions', 'M3 12a9 9 0 1 0 3-6.7M3 4v4h4M12 8v4l3 2', 'journal.voir'],
        ],
    ];

    /* Chaque personne ne voit que les pages auxquelles elle a droit ('admin' = administratrice seulement). */
    $moi = auth()->user();
    $adminNav = collect($adminNav)
        ->map(fn ($liens) => array_values(array_filter($liens, fn ($l) => match ($l[3]) {
            'admin' => $moi->isAdmin(),
            'personnel' => $moi->estPersonnel(),
            'equipe' => $moi->peutVoirPlanningEquipe(),
            default => $moi->aPermission($l[3]),
        })))
        ->filter()
        ->all();
@endphp
<aside class="adm-sidebar" id="adm-sidebar" aria-label="Navigation · Gestion">
  <a class="brand" href="{{ route('home') }}" aria-label="Pharmacie du Plateau, accueil du site">
    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M9 2.8h6v6.1h6.1v6.2H15v6.1H9v-6.1H2.9V8.9H9V2.8Z" fill="currentColor"/><path d="M17.8 4.5c1.9.2 2.8 1.1 3 3" stroke="#f58220" stroke-width="1.2" stroke-linecap="round"/></svg></span>
    <span class="brand-copy"><span class="brand-name">Pharmacie du Plateau</span><span class="brand-country">Gestion</span></span>
  </a>

  <div class="adm-role">
    <strong>{{ auth()->user()->name }}</strong>
    <span>{{ auth()->user()->isAdmin() ? 'Administratrice' : 'Employé(e)' }}</span>
  </div>

  <nav class="adm-nav" aria-label="Gestion">
    @foreach ($adminNav as $group => $links)
      <p class="adm-nav-group">{{ $group }}</p>
      @foreach ($links as [$href, $label, $icon, $acces])
        <a href="{{ route($href) }}" @if (request()->routeIs($href)) aria-current="page" @endif>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="{{ $icon }}"/></svg>
          <span>{{ $label }}</span>@if ($href === 'messagerie-pro') <span class="badge" data-messagerie-count hidden></span>@endif
        </a>
      @endforeach
    @endforeach
  </nav>

  <div class="adm-sidebar-foot adm-nav">
    <a href="{{ route('home') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 11 9-7 9 7M5 10v10h14V10"/></svg>
      <span>Site public</span>
    </a>
    <a href="{{ route('password.edit') }}">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="4" y="11" width="16" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
      <span>Modifier mon mot de passe</span>
    </a>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="adm-logout">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l5-5-5-5M15 12H4"/></svg>
      <span>Se déconnecter</span>
      </button>
    </form>
  </div>
</aside>
