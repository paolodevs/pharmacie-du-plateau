@extends('layouts.admin')

@section('title', 'Commandes de miel · Pharmacie du Plateau')
@section('description', 'Suivi et traitement des commandes de miel.')
@section('page', 'admin-commandes-miel')
@section('crumb', 'Commandes de miel')
@section('heading', 'Commandes de miel')
@section('lead', 'Les commandes concernent uniquement le miel. La disponibilité, le prix non communiqué et le retrait sont confirmés par la pharmacie.')
@section('reel', true)

@section('content')
  @if (session('status'))
    <div class="notice" role="status">{{ session('status') }}</div>
  @endif
  @if ($errors->any())
    <div class="notice notice-warning" role="alert">
      <ul>
        @foreach ($errors->all() as $erreur)
          <li>{{ $erreur }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="table-toolbar">
    <h2>Commandes reçues</h2>
    <span class="badge">{{ $enAttente }} en attente</span>
  </div>

  @if ($commandes->isEmpty())
    <p class="muted">Aucune commande de miel n’a été transmise.</p>
  @else
    <div class="data-table-wrap">
      <table class="data-table">
        <caption class="visually-hidden">Commandes de miel et leur état</caption>
        <thead>
          <tr>
            <th scope="col">Commande</th>
            <th scope="col">Client</th>
            <th scope="col">Miel et format</th>
            <th scope="col">Montant indicatif</th>
            <th scope="col">État</th>
            <th scope="col">Mise à jour</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($commandes as $commande)
            <tr>
              <td>#{{ $commande->id }}<br><span class="small">{{ $commande->created_at->format('d/m/Y H:i') }}</span></td>
              <td>{{ $commande->client?->name ?? $commande->compteArchive?->nom ?? 'Compte fermé' }}</td>
              <td>{{ $commande->produit_nom }}<br>{{ $commande->format_nom }} × {{ $commande->quantite }}</td>
              <td>{{ $commande->montant_total_fcfa === null ? 'Prix non communiqué' : number_format($commande->montant_total_fcfa, 0, ',', ' ').' FCFA' }}</td>
              <td>{{ $commande->libelleStatut() }}</td>
              <td>
                @if ($commande->statutsSuivants() !== [])
                  <form method="POST" action="{{ route('commandes-miel.statut', $commande) }}">
                    @csrf
                    @method('PUT')
                    <label class="visually-hidden" for="statut-{{ $commande->id }}">Nouvel état de la commande #{{ $commande->id }}</label>
                    <select id="statut-{{ $commande->id }}" name="statut" required>
                      <option value="">Choisir</option>
                      @foreach ($commande->statutsSuivants() as $statut)
                        <option value="{{ $statut }}">{{ \App\Models\CommandeMiel::STATUTS[$statut] }}</option>
                      @endforeach
                    </select>
                    <button class="button button-small" type="submit">Enregistrer</button>
                  </form>
                @else
                  <span class="small muted">État final</span>
                @endif
                @if ($commande->historiques->count() > 1)
                  <details>
                    <summary>Historique</summary>
                    <ol>
                      @foreach ($commande->historiques as $historique)
                        <li>
                          {{ \App\Models\CommandeMiel::STATUTS[$historique->nouveau_statut] ?? $historique->nouveau_statut }}
                          · {{ $historique->created_at->format('d/m/Y H:i') }}
                          · {{ $historique->acteur?->name ?? $historique->acteurArchive?->nom ?? 'Compte fermé' }}
                        </li>
                      @endforeach
                    </ol>
                  </details>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    {{ $commandes->links() }}
  @endif
@endsection
