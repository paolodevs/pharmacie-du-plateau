@extends('layouts.app')

@section('title', 'Demandes à traiter · Pharmacie du Plateau')
@section('description', 'File des demandes des clients : ordonnances et disponibilité de produits.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="file-pro">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <span>Espace professionnel</span>
      </div>
      <span class="eyebrow reveal">Espace professionnel</span>
      <h1 class="display-title page-title" data-split-title>Demandes à traiter</h1>
      <p class="lead reveal">Prenez une demande en charge pour la traiter : les autres employés voient alors qu’elle est occupée.</p>
    </div>
  </section>

  <section class="section">
    <div class="container">
      @if (session('status'))
        <div class="notice"><span class="notice-icon" aria-hidden="true">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" role="alert"><span class="notice-icon" aria-hidden="true">!</span><p>{{ $errors->first() }}</p></div>
      @endif

      <div class="table-toolbar"><h2 style="font-size:1.8rem">À traiter</h2><span class="badge">{{ $aTraiter->count() }}</span></div>
      @if ($aTraiter->isEmpty())
        <p class="muted">Aucune demande en attente.</p>
      @else
        <div class="data-table-wrap">
          <table class="data-table">
            <caption class="visually-hidden">Demandes en attente ou en cours</caption>
            <thead><tr><th scope="col">N°</th><th scope="col">Reçue</th><th scope="col">Type</th><th scope="col">Client</th><th scope="col">État</th><th scope="col">Action</th></tr></thead>
            <tbody>
              @foreach ($aTraiter as $d)
                <tr>
                  <td>#{{ $d->id }}</td>
                  <td>{{ $d->created_at->format('d/m H:i') }}</td>
                  <td>{{ $d->libelleType() }}@if ($d->aUneOrdonnance()) · <span class="small">fichier joint</span>@endif</td>
                  <td>{{ $d->client?->name }}</td>
                  <td>
                    @if ($d->statut === 'nouvelle')<span class="badge badge-new">Nouvelle</span>
                    @else<span class="badge badge-pending">Prise en charge par {{ $d->prisePar?->name ?? '…' }}</span>@endif
                  </td>
                  <td><a href="{{ route('demandes.show', $d) }}" data-transition>Ouvrir</a></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif

      <div class="table-toolbar" style="margin-top:34px"><h2 style="font-size:1.8rem">Dernières demandes traitées</h2></div>
      @if ($traitees->isEmpty())
        <p class="muted">Aucune demande traitée pour l’instant.</p>
      @else
        <div class="data-table-wrap">
          <table class="data-table">
            <caption class="visually-hidden">Dernières demandes traitées</caption>
            <thead><tr><th scope="col">N°</th><th scope="col">Traitée le</th><th scope="col">Type</th><th scope="col">Client</th><th scope="col">Traitée par</th><th scope="col">Action</th></tr></thead>
            <tbody>
              @foreach ($traitees as $d)
                <tr>
                  <td>#{{ $d->id }}</td>
                  <td>{{ $d->traitee_le?->format('d/m H:i') }}</td>
                  <td>{{ $d->libelleType() }}</td>
                  <td>{{ $d->client?->name }}</td>
                  <td>{{ $d->prisePar?->name }}</td>
                  <td><a href="{{ route('demandes.show', $d) }}" data-transition>Voir</a></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </section>
</main>
@endsection
