@extends('layouts.app')

@section('title', 'Demande #'.$demande->id.' · Pharmacie du Plateau')
@section('description', 'Détail et traitement d’une demande de client.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="detail-pro">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('file-pro') }}" data-transition>Demandes</a>
        <span aria-hidden="true">/</span>
        <span>#{{ $demande->id }}</span>
      </div>
      <span class="eyebrow reveal">{{ $demande->libelleType() }}</span>
      <h1 class="display-title page-title" data-split-title>Demande #{{ $demande->id }}</h1>
      <p class="lead reveal">{{ $demande->client?->name }} · reçue le {{ $demande->created_at->format('d/m/Y à H:i') }} · {{ $demande->libelleStatut() }}</p>
    </div>
  </section>

  <section class="section">
    <div class="narrow">
      @if (session('status'))
        <div class="notice"><span class="notice-icon" aria-hidden="true">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" role="alert"><span class="notice-icon" aria-hidden="true">!</span><p>{{ $errors->first() }}</p></div>
      @endif

      <div class="form-panel">
        <h2 style="font-size:1.4rem">Message du client</h2>
        <p style="white-space:pre-line">{{ $demande->message ?: 'Aucun message écrit.' }}</p>

        @if ($demande->aUneOrdonnance())
          @if ($estMoi && $demande->statut === 'en_cours')
            <p><a class="button button-small" href="{{ route('demandes.ordonnance', $demande) }}" target="_blank" rel="noopener">Voir l’ordonnance</a></p>
            <p class="small muted">Elle sera supprimée dès que vous enverrez votre réponse.</p>
          @else
            <p class="small muted">Une ordonnance est jointe : prenez la demande en charge pour la voir.</p>
          @endif
        @elseif ($demande->ordonnance_supprimee_le)
          <p class="small muted">Ordonnance supprimée le {{ $demande->ordonnance_supprimee_le->format('d/m/Y H:i') }}.</p>
        @endif
      </div>

      @if ($demande->statut === 'nouvelle')
        <form method="POST" action="{{ route('demandes.prendre', $demande) }}" style="margin-top:18px">
          @csrf
          <button class="button" type="submit">Prendre en charge</button>
        </form>
      @elseif ($demande->statut === 'en_cours')
        @if ($estMoi)
          <form class="form-panel" method="POST" action="{{ route('demandes.repondre', $demande) }}" style="margin-top:18px">
            @csrf
            <h2 style="font-size:1.4rem">Votre réponse au client</h2>
            <div class="field">
              <label for="r-reponse">Réponse</label>
              <textarea id="r-reponse" name="reponse" rows="5" maxlength="1500" required>{{ old('reponse') }}</textarea>
            </div>
            <button class="button" type="submit">Envoyer la réponse et terminer</button>
          </form>
        @else
          <div class="notice" style="margin-top:18px"><span class="notice-icon" aria-hidden="true">i</span><p>Prise en charge par {{ $demande->prisePar?->name ?? 'un collègue' }}.</p></div>
        @endif

        @if ($estMoi || auth()->user()->isAdmin())
          <form method="POST" action="{{ route('demandes.liberer', $demande) }}" style="margin-top:12px">
            @csrf
            <button class="button button-small button-secondary" type="submit">Libérer la demande</button>
          </form>
        @endif
      @else
        <div class="notice" style="margin-top:18px"><span class="notice-icon" aria-hidden="true">✓</span><p><strong>Traitée par {{ $demande->prisePar?->name }}</strong> le {{ $demande->traitee_le?->format('d/m/Y H:i') }}.<br><span style="white-space:pre-line">{{ $demande->reponse }}</span></p></div>
      @endif
    </div>
  </section>
</main>
@endsection
