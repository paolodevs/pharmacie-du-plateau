@extends('layouts.admin')

@section('title', 'Publications de sensibilisation · Pharmacie du Plateau')
@section('description', 'Gestion des publications de sensibilisation.')
@section('page', 'admin-publications')
@section('crumb', 'Publications')
@section('heading', 'Publications de sensibilisation')
@section('lead', 'Rédigez, publiez ou retirez les articles affichés sur le site.')
@section('reel', true)

@section('content')
  @if (session('status'))
    <div class="notice" role="status">{{ session('status') }}</div>
  @endif

  <div class="button-row" style="justify-content:space-between;margin:20px 0">
    <form method="GET" action="{{ route('admin-publications') }}" class="button-row">
      <label for="statut">Filtrer par statut</label>
      <select id="statut" name="statut">
        <option value="">Tous les statuts</option>
        <option value="brouillon" @selected(request('statut') === 'brouillon')>Brouillon</option>
        <option value="publie" @selected(request('statut') === 'publie')>Publié</option>
        <option value="retire" @selected(request('statut') === 'retire')>Retiré</option>
      </select>
      <button class="button button-secondary" type="submit">Filtrer</button>
    </form>
    <a class="button" href="{{ route('publications.create') }}">Créer une publication</a>
  </div>

  <div class="card-grid two">
    @forelse ($publications as $publication)
      <article class="surface-card">
        <span class="badge">{{ ['brouillon' => 'Brouillon', 'publie' => 'Publié', 'retire' => 'Retiré'][$publication->statut] ?? 'Inconnu' }}</span>
        <h2>{{ $publication->titre }}</h2>
        <p>{{ $publication->resume }}</p>
        @if ($publication->publie_le)
          <p class="small muted">Date de publication : {{ $publication->publie_le->format('d/m/Y H:i') }}</p>
        @endif
        <div class="button-row">
          <a class="button button-secondary" href="{{ route('publications.edit', $publication) }}">Modifier</a>
          @if ($publication->statut === 'publie')
            <form method="POST" action="{{ route('publications.retirer', $publication) }}">
              @csrf
              @method('PUT')
              <button class="button button-secondary" type="submit">Retirer du site</button>
            </form>
            <form method="POST" action="{{ route('publications.brouillon', $publication) }}">
              @csrf
              @method('PUT')
              <button class="button button-secondary" type="submit">Remettre en brouillon</button>
            </form>
          @else
            <form method="POST" action="{{ route('publications.publier', $publication) }}">
              @csrf
              @method('PUT')
              <button class="button" type="submit">Publier</button>
            </form>
            @if ($publication->statut === 'retire')
              <form method="POST" action="{{ route('publications.brouillon', $publication) }}">
                @csrf
                @method('PUT')
                <button class="button button-secondary" type="submit">Remettre en brouillon</button>
              </form>
            @endif
            <form method="POST" action="{{ route('publications.destroy', $publication) }}" onsubmit="return confirm('Supprimer cette publication ?')">
              @csrf
              @method('DELETE')
              <button class="button button-secondary" type="submit">Supprimer</button>
            </form>
          @endif
        </div>
      </article>
    @empty
      <p>Aucune publication pour ce filtre.</p>
    @endforelse
  </div>

  @if ($publications->hasPages())
    <div class="section-tight">{{ $publications->links() }}</div>
  @endif
@endsection
