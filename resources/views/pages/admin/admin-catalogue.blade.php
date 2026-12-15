@extends('layouts.admin')

@section('title', 'Gestion du miel & catalogue · Pharmacie du Plateau')
@section('description', 'Gestion des produits affichés dans le catalogue informatif et sur la page miel.')
@section('page', 'admin-catalogue')
@section('crumb', 'Miel & catalogue')
@section('heading', 'Gestion du miel & catalogue')
@section('lead', 'Ces fiches sont informatives : aucune gestion de stock ni vente à distance.')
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

  <section class="section-tight admin-product-section">
    <h2>Ajouter un produit</h2>
    <form class="surface-card admin-product-form" method="POST" action="{{ route('produits.store') }}">
      @csrf
      <div class="admin-form-grid">
        <div class="form-group">
          <label for="categorie">Rubrique</label>
          <select id="categorie" name="categorie" required>
            <option value="catalogue" @selected(old('categorie') === 'catalogue')>Catalogue informatif</option>
            <option value="miel" @selected(old('categorie') === 'miel')>Miel</option>
          </select>
        </div>
        <div class="form-group">
          <label for="nom">Nom</label>
          <input id="nom" name="nom" type="text" maxlength="160" required value="{{ old('nom') }}">
        </div>
        <div class="form-group">
          <label for="description">Description (facultative)</label>
          <input id="description" name="description" type="text" maxlength="500" value="{{ old('description') }}">
        </div>
        <div class="form-group">
          <label for="format">Format (facultatif)</label>
          <input id="format" name="format" type="text" maxlength="160" value="{{ old('format') }}">
        </div>
        <div class="form-group">
          <label for="prix_fcfa">Prix indicatif en FCFA (facultatif)</label>
          <input id="prix_fcfa" name="prix_fcfa" type="number" min="0" max="10000000" step="1" value="{{ old('prix_fcfa') }}">
        </div>
        <div class="form-group">
          <label for="position">Position</label>
          <input id="position" name="position" type="number" min="0" max="9999" step="1" value="{{ old('position', 0) }}">
        </div>
      </div>
      <label class="admin-checkbox">
        <input type="hidden" name="visible" value="0">
        <input type="checkbox" name="visible" value="1" @checked(old('visible', '1') === '1')>
        Visible sur le site
      </label>
      <div class="button-row admin-form-actions">
        <button class="button" type="submit">Ajouter le produit</button>
      </div>
    </form>
  </section>

  <section class="section-tight">
    <h2>Produits enregistrés</h2>
    <div class="card-grid two">
      @forelse ($produits as $produit)
        <article class="surface-card admin-product-card">
          <span class="badge">{{ $produit->categorie === 'miel' ? 'Miel' : 'Catalogue' }} · {{ $produit->visible ? 'Visible' : 'Masqué' }}</span>
          <form method="POST" action="{{ route('produits.update', $produit) }}">
            @csrf
            @method('PUT')
            <div class="admin-product-card-grid">
              <div class="form-group">
                <label for="nom-{{ $produit->id }}">Nom</label>
                <input id="nom-{{ $produit->id }}" name="nom" type="text" maxlength="160" required value="{{ $produit->nom }}">
              </div>
              <div class="form-group">
                <label for="description-{{ $produit->id }}">Description</label>
                <input id="description-{{ $produit->id }}" name="description" type="text" maxlength="500" value="{{ $produit->description }}">
              </div>
              <div class="form-group">
                <label for="format-{{ $produit->id }}">Format</label>
                <input id="format-{{ $produit->id }}" name="format" type="text" maxlength="160" value="{{ $produit->format }}">
              </div>
              <div class="form-group">
                <label for="prix-{{ $produit->id }}">Prix indicatif en FCFA</label>
                <input id="prix-{{ $produit->id }}" name="prix_fcfa" type="number" min="0" max="10000000" step="1" value="{{ $produit->prix_fcfa }}">
              </div>
              <div class="form-group">
                <label for="position-{{ $produit->id }}">Position</label>
                <input id="position-{{ $produit->id }}" name="position" type="number" min="0" max="9999" step="1" value="{{ $produit->position }}">
              </div>
            </div>
            <div class="button-row admin-card-actions">
              <button class="button" type="submit">Enregistrer</button>
            </div>
          </form>
          <div class="button-row" style="margin-top:12px">
            <form method="POST" action="{{ route('produits.visibilite', $produit) }}">
              @csrf
              @method('PUT')
              <button class="button button-secondary" type="submit">{{ $produit->visible ? 'Masquer' : 'Rendre visible' }}</button>
            </form>
            <form method="POST" action="{{ route('produits.destroy', $produit) }}" onsubmit="return confirm('Supprimer ce produit ?')">
              @csrf
              @method('DELETE')
              <button class="button button-secondary" type="submit">Supprimer</button>
            </form>
          </div>
        </article>
      @empty
        <p>Aucun produit enregistré.</p>
      @endforelse
    </div>
  </section>
@endsection
