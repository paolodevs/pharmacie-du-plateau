@extends('layouts.app')

@section('title', 'Demande #'.$demande->id.' · Pharmacie du Plateau')
@section('description', 'Détail et traitement d’une demande de client.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="detail-pro">
  <section class="section">
    <div class="narrow">
      <h1 class="display-title page-title">Demande #{{ $demande->id }}</h1>
      <p class="lead" style="margin-bottom:22px">{{ $demande->libelleType() }} · {{ $demande->client?->name }} · reçue le {{ $demande->created_at->format('d/m/Y à H:i') }} · {{ $demande->libelleStatut() }}</p>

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

      @if ($demande->transferts->isNotEmpty())
        <section class="form-panel" style="margin-top:18px">
          <h2 style="font-size:1.4rem">Historique des transferts</h2>
          <ol>
            @foreach ($demande->transferts as $transfert)
              <li>
                {{ $transfert->ancien_responsable_nom }} → {{ $transfert->nouveau_responsable_nom }}
                · transférée par {{ $transfert->acteur_nom }}
                · {{ $transfert->created_at->format('d/m/Y H:i') }}
                @if ($transfert->motif)
                  <p style="white-space:pre-line">{{ $transfert->motif }}</p>
                @endif
              </li>
            @endforeach
          </ol>
        </section>
      @endif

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
        @if ($peutTransferer && $destinataires->isNotEmpty())
          <form class="form-panel" method="POST" action="{{ route('demandes.transfert', $demande) }}" style="margin-top:18px">
            @csrf
            <h2 style="font-size:1.4rem">Transférer la demande</h2>
            <div class="field">
              <label for="nouveau-responsable">Employé actif autorisé</label>
              <select id="nouveau-responsable" name="nouveau_responsable_id" required>
                <option value="">Choisir un collègue</option>
                @foreach ($destinataires as $destinataire)
                  <option value="{{ $destinataire->id }}" @selected((string) old('nouveau_responsable_id') === (string) $destinataire->id)>{{ $destinataire->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="field">
              <label for="motif-transfert">Motif (facultatif)</label>
              <textarea id="motif-transfert" name="motif" rows="3" maxlength="500">{{ old('motif') }}</textarea>
            </div>
            <button class="button button-secondary" type="submit">Transférer à l’équipe</button>
          </form>
        @endif
      @else
        <div class="notice" style="margin-top:18px"><span class="notice-icon" aria-hidden="true">✓</span><p><strong>Traitée par {{ $demande->prisePar?->name }}</strong> le {{ $demande->traitee_le?->format('d/m/Y H:i') }}.<br><span style="white-space:pre-line">{{ $demande->reponse }}</span></p></div>
      @endif
    </div>
  </section>
</main>
@endsection
