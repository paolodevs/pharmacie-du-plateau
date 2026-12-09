@extends('layouts.admin')

@section('title', 'Clients · Pharmacie du Plateau')
@section('description', 'Liste réduite des comptes clients : suspension et réactivation seulement.')
@section('page', 'admin-clients')
@section('crumb', 'Clients')
@section('heading', 'Clients')
@section('lead', 'Les clients créent et gèrent eux-mêmes leur compte. Vous pouvez seulement suspendre un compte abusif, puis le réactiver. Les adresses e-mail sont partiellement masquées pour protéger leurs données.')
@section('reel', '1')

@section('content')
@if (session('status'))
  <div class="notice"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
@endif
@if ($errors->any())
  <div class="notice notice-danger"><span class="notice-icon">!</span><p>{{ $errors->first() }}</p></div>
@endif

<div class="table-toolbar"><h2 style="font-size:1.8rem">Comptes clients</h2><span class="badge">{{ $clients->total() }} résultat{{ $clients->total() > 1 ? 's' : '' }}</span></div>

<form method="GET" action="{{ route('admin-clients') }}" class="adm-filters" role="search">
  <input class="filter-control" type="search" name="q" value="{{ $q }}" placeholder="Nom ou e-mail" aria-label="Rechercher un client">
  <select class="filter-control" name="statut" aria-label="Filtrer par état">
    <option value="">Tous les états</option>
    <option value="actif" @selected($statut === 'actif')>Actifs</option>
    <option value="suspendu" @selected($statut === 'suspendu')>Suspendus</option>
  </select>
  <button class="button button-small" type="submit">Filtrer</button>
  @if ($q !== '' || $statut) <a class="button button-small button-secondary" href="{{ route('admin-clients') }}">Réinitialiser</a> @endif
</form>

@if ($clients->isEmpty())
  <p class="muted">Aucun client ne correspond à cette recherche.</p>
@else
  <div class="data-table-wrap">
    <table class="data-table adm-stacked">
      <caption class="visually-hidden">Comptes clients</caption>
      <thead><tr><th>Client</th><th>Inscrit le</th><th>État</th><th>Action</th></tr></thead>
      <tbody>
        @foreach ($clients as $c)
          <tr>
            <td data-label="Client"><strong>{{ $c->name }}</strong><br><span class="small muted">{{ $c->emailMasque() }}</span></td>
            <td data-label="Inscrit le">{{ $c->created_at->format('d/m/Y') }}</td>
            <td data-label="État"><span class="badge">{{ $c->actif ? 'Actif' : 'Suspendu' }}</span></td>
            <td data-label="Action">
              @if ($c->actif)
                <form method="POST" action="{{ route('clients.suspendre', $c) }}" onsubmit="return confirm('Suspendre ce compte client ? La personne sera déconnectée et ne pourra plus se connecter.');">
                  @csrf
                  @method('PUT')
                  <button class="button button-small" type="submit">Suspendre</button>
                </form>
              @else
                <form method="POST" action="{{ route('clients.reactiver', $c) }}">
                  @csrf
                  @method('PUT')
                  <button class="button button-small" type="submit">Réactiver</button>
                </form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @if ($clients->hasPages())
    <p class="small" style="margin-top:14px">
      @if ($clients->previousPageUrl()) <a href="{{ $clients->previousPageUrl() }}">← Précédents</a> @endif
      Page {{ $clients->currentPage() }} sur {{ $clients->lastPage() }}
      @if ($clients->nextPageUrl()) <a href="{{ $clients->nextPageUrl() }}">Suivants →</a> @endif
    </p>
  @endif
@endif
<p class="small muted" style="margin-top:14px">Un client qui supprime son compte disparaît de cette liste : son identité est archivée à part, pour la durée de conservation prévue.</p>
@endsection
