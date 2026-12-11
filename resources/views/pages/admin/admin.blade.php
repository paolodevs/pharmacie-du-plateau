@extends('layouts.admin')

@section('title', 'Tableau de bord · Gestion · Pharmacie du Plateau')
@section('description', 'Vue d’ensemble des demandes, comptes, planning et activités récentes.')
@section('page', 'admin')
@section('crumb', 'Tableau de bord')
@section('heading', 'Tableau de bord')
@section('lead', 'Indicateurs actualisés depuis les données de la pharmacie. Aucun contenu de demande ni nom de client n’est affiché.')
@section('badge', 'Données actualisées à l’ouverture')
@section('reel', '1')

@section('content')
<div class="adm-kpis">
  @if (auth()->user()->aPermission('demandes.repondre'))
    <a class="adm-kpi" href="{{ route('file-pro') }}" aria-label="Ouvrir les demandes nouvelles">
      <span class="adm-kpi-label">Nouvelles demandes</span>
      <span class="adm-kpi-number" data-metric="nouvelles" data-count-up="{{ $nouvelles }}">{{ $nouvelles }}</span>
      <span class="adm-kpi-caption">Voir la file des demandes</span>
    </a>
    <a class="adm-kpi" href="{{ route('file-pro') }}" aria-label="Ouvrir les demandes en cours">
      <span class="adm-kpi-label">Demandes en cours</span>
      <span class="adm-kpi-number" data-metric="en_cours" data-count-up="{{ $en_cours }}">{{ $en_cours }}</span>
      <span class="adm-kpi-caption">Voir la file des demandes</span>
    </a>
    <a class="adm-kpi" href="{{ route('file-pro') }}" aria-label="Ouvrir la file des demandes traitées cette semaine">
      <span class="adm-kpi-label">Traitées cette semaine</span>
      <span class="adm-kpi-number" data-metric="traitees_semaine" data-count-up="{{ $traitees_semaine }}">{{ $traitees_semaine }}</span>
      <span class="adm-kpi-caption">Depuis lundi</span>
    </a>
    <a class="adm-kpi" href="{{ route('file-pro') }}" aria-label="Ouvrir la file des demandes traitées aujourd’hui">
      <span class="adm-kpi-label">Traitées aujourd’hui</span>
      <span class="adm-kpi-number" data-metric="traitees_aujourdhui" data-count-up="{{ $traitees_aujourdhui }}">{{ $traitees_aujourdhui }}</span>
      <span class="adm-kpi-caption">Depuis minuit</span>
    </a>
  @endif

  <a class="adm-kpi" href="{{ route('admin-clients') }}" aria-label="Gérer les clients">
    <span class="adm-kpi-label">Clients actifs</span>
    <span class="adm-kpi-number" data-metric="clients_actifs" data-count-up="{{ $clients_actifs }}">{{ $clients_actifs }}</span>
    <span class="adm-kpi-caption">Comptes non supprimés</span>
  </a>
  <a class="adm-kpi" href="{{ route('admin-comptes') }}" aria-label="Gérer les comptes du personnel">
    <span class="adm-kpi-label">Personnel actif</span>
    <span class="adm-kpi-number" data-metric="personnel_actif" data-count-up="{{ $personnel_actif }}">{{ $personnel_actif }}</span>
    <span class="adm-kpi-caption">Administratrice et employés</span>
  </a>
  <a class="adm-kpi" href="{{ route('planning-equipe') }}" aria-label="Consulter le planning de l’équipe">
    <span class="adm-kpi-label">Tâches cette semaine</span>
    <span class="adm-kpi-number" data-metric="taches_total" data-count-up="{{ $taches_total }}">{{ $taches_total }}</span>
    <span class="adm-kpi-caption">{{ $taches_terminees }} tâche{{ $taches_terminees === 1 ? '' : 's' }} terminée{{ $taches_terminees === 1 ? '' : 's' }} · {{ $taches_verifiees }} vérifiée{{ $taches_verifiees === 1 ? '' : 's' }}</span>
  </a>
</div>

<div class="adm-grid">
  @if (auth()->user()->aPermission('demandes.repondre'))
    <section class="adm-card" aria-labelledby="requests-title">
      <div class="adm-card-head">
        <h2 id="requests-title">Demandes à traiter</h2>
        <span class="adm-count">{{ $nouvelles + $en_cours }}</span>
      </div>
      @if ($nouvelles + $en_cours === 0)
        <div class="adm-empty">
          <strong>Aucune demande</strong>
          <p>Il n’y a aucune demande nouvelle ou en cours de traitement.</p>
        </div>
      @else
        <p>{{ $nouvelles }} nouvelle{{ $nouvelles === 1 ? '' : 's' }} · {{ $en_cours }} en cours</p>
      @endif
      <a class="adm-add" href="{{ route('file-pro') }}">Ouvrir la file des demandes</a>
    </section>
  @endif

  <aside class="adm-side">
    <section class="adm-card" aria-labelledby="duty-title">
      <div class="adm-card-head">
        <h2 id="duty-title">Prochaine garde</h2>
      </div>
      @if ($prochaineGarde)
        <ul class="adm-duty">
          <li>
            <strong>{{ $prochaineGarde['enCours'] ? 'Garde en cours' : 'Prochaine garde' }}</strong>
            <span>Du {{ $prochaineGarde['debut']->format('d/m/Y') }} au {{ $prochaineGarde['fin']->format('d/m/Y') }}</span>
          </li>
        </ul>
      @else
        <p class="muted">Aucune garde prévue</p>
      @endif
      <a class="adm-add" href="{{ route('admin-planning') }}">Gérer les horaires et les gardes</a>
    </section>

    <section class="adm-card" aria-labelledby="log-title">
      <div class="adm-card-head">
        <h2 id="log-title">Dernières actions</h2>
        <a class="adm-arrow" href="{{ route('journal-actions') }}">Journal <span aria-hidden="true">→</span></a>
      </div>
      <ul class="adm-minilog">
        @forelse ($actions as $action)
          <li>
            <span>{{ $action->created_at->format('d/m/Y H:i') }}</span>
            {{ $action->libelle() }} · {{ $action->auteur ?? 'Compte supprimé' }}
          </li>
        @empty
          <li>Aucune action</li>
        @endforelse
      </ul>
    </section>
  </aside>
</div>
@endsection
