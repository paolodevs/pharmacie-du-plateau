@extends('layouts.app')

@section('title', 'Mes commandes · Pharmacie du Plateau')
@section('description', 'Consultez les commandes de miel transmises à la Pharmacie du Plateau.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="mes-commandes">
  <section class="section">
    <div class="narrow content-copy">
      <h1 class="display-title page-title">Mes commandes</h1>
      @if (session('status'))
        <div class="notice" role="status"><span class="notice-icon" aria-hidden="true">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" role="alert"><span class="notice-icon" aria-hidden="true">!</span><p>{{ $errors->first() }}</p></div>
      @endif

      <p>Les commandes de cette page concernent uniquement le miel. La pharmacie confirmera la disponibilité, le prix lorsqu’il n’est pas communiqué et les modalités de retrait.</p>
      <p><a class="button button-secondary" href="{{ route('miel') }}" data-transition>Découvrir le miel</a></p>

      <h2>Commandes transmises</h2>
      @forelse ($commandes as $commande)
        <article class="form-panel" style="margin-top:14px">
          <p>
            <strong>Commande #{{ $commande->id }}</strong>
            · {{ $commande->created_at->format('d/m/Y à H:i') }}
            · <span class="badge">{{ $commande->libelleStatut() }}</span>
          </p>
          <p>{{ $commande->produit_nom }} · {{ $commande->format_nom }} · {{ $commande->quantite }} {{ $commande->quantite === 1 ? 'pot' : 'pots' }}</p>
          <p>
            Prix unitaire :
            {{ $commande->prix_unitaire_fcfa === null ? 'prix non communiqué' : number_format($commande->prix_unitaire_fcfa, 0, ',', ' ').' FCFA' }}
            <br>
            Montant indicatif :
            {{ $commande->montant_total_fcfa === null ? 'à confirmer en pharmacie' : number_format($commande->montant_total_fcfa, 0, ',', ' ').' FCFA' }}
          </p>
          <h3>Suivi</h3>
          <ol>
            @foreach ($commande->historiques as $historique)
              <li>{{ \App\Models\CommandeMiel::STATUTS[$historique->nouveau_statut] ?? $historique->nouveau_statut }} · {{ $historique->created_at->format('d/m/Y à H:i') }}</li>
            @endforeach
          </ol>
        </article>
      @empty
        <p class="muted">Vous n’avez pas encore transmis de commande de miel.</p>
      @endforelse
      {{ $commandes->links() }}
    </div>
  </section>
</main>
@endsection