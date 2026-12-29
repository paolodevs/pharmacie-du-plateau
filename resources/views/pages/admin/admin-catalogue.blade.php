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
    <form class="surface-card admin-product-form" method="POST" action="{{ route('produits.store') }}" data-vitrine-catalogue="{{ route('catalogue') }}" data-vitrine-miel="{{ route('miel') }}">
      @csrf
      <div class="admin-form-grid">
        <div class="form-group">
          <label for="categorie">Rubrique</label>
          <select id="categorie" name="categorie" data-product-category required>
            <optgroup label="Catalogue informatif">
              <option value="catalogue" data-catalogue-family="cosmetiques" @selected(old('categorie', 'catalogue') === 'catalogue' && (int) old('position', 0) <= 6)>Cosmétiques</option>
              <option value="catalogue" data-catalogue-family="consommables" @selected(old('categorie') === 'catalogue' && (int) old('position', 0) > 6)>Consommables médicaux</option>
            </optgroup>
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
      </div>
      <input type="hidden" name="position" value="{{ old('position', 0) }}" data-product-position>
      <label class="admin-checkbox">
        <input type="hidden" name="visible" value="0">
        <input type="checkbox" name="visible" value="1" @checked(old('visible', '1') === '1')>
        Visible sur le site
      </label>

      <input type="hidden" name="format" value="{{ old('format') }}">
      <input type="hidden" name="prix_fcfa" value="{{ old('prix_fcfa') }}">
      <div class="admin-honey-builder" data-honey-builder>
        <div class="admin-honey-formats-header">
          <div>
            <strong>Formats disponibles du miel</strong>
            <p class="small muted">Ajoutez les tailles de pots et leurs prix indicatifs. Avec le traitement actuel, seule la première ligne peut être enregistrée.</p>
          </div>
          <button class="button button-small button-secondary" type="button" data-honey-add>Ajouter un format</button>
        </div>
        <div class="admin-honey-formats" data-honey-formats></div>
      </div>

      <div class="button-row admin-form-actions">
        <button class="button" type="submit">Ajouter le produit</button>
      </div>
    </form>
  </section>

  <section class="section-tight">
    <div class="admin-products-heading">
      <div>
        <h2>Produits enregistrés</h2>
        <p class="small muted">Modifiez les informations, puis enregistrez chaque fiche individuellement.</p>
      </div>
      <span class="admin-products-count">{{ $produits->count() }} {{ $produits->count() === 1 ? 'produit' : 'produits' }}</span>
    </div>
    <div class="card-grid two admin-product-grid">
      @forelse ($produits as $produit)
        <article class="surface-card admin-product-card">
          <div class="admin-product-card-heading">
            <div class="admin-product-card-title">
              <span class="admin-product-category-mark" aria-hidden="true">{{ $produit->categorie === 'miel' ? '✿' : '＋' }}</span>
              <div>
                <h3>{{ $produit->nom }}</h3>
              </div>
            </div>
          </div>
          <form method="POST" action="{{ route('produits.update', $produit) }}" data-preview-url="{{ $produit->categorie === 'miel' ? route('miel') : route('catalogue') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="position" value="{{ $produit->position }}" data-product-position>
            <div class="admin-product-card-grid">
              <div class="form-group">
                <label for="nom-{{ $produit->id }}">Nom</label>
                <input id="nom-{{ $produit->id }}" name="nom" type="text" maxlength="160" required value="{{ $produit->nom }}">
              </div>
              @if ($produit->categorie === 'catalogue')
                <div class="form-group">
                  <label for="famille-{{ $produit->id }}">Rubrique du catalogue</label>
                  <select id="famille-{{ $produit->id }}" data-catalogue-family-select>
                    <option value="cosmetiques" @selected($produit->position <= 6)>Cosmétiques</option>
                    <option value="consommables" @selected($produit->position > 6)>Consommables médicaux</option>
                  </select>
                </div>
              @endif
              <div class="form-group admin-product-description">
                <label for="description-{{ $produit->id }}">Description</label>
                <input id="description-{{ $produit->id }}" name="description" type="text" maxlength="500" value="{{ $produit->description }}">
              </div>
            </div>
            @if ($produit->categorie === 'miel')
              <input type="hidden" name="format" value="{{ $produit->format }}">
              <input type="hidden" name="prix_fcfa" value="{{ $produit->prix_fcfa }}">
              <div class="admin-honey-builder" data-honey-builder>
                <div class="admin-honey-formats-header">
                  <div><strong>Formats disponibles du miel</strong><p class="small muted">Format principal et prix indicatif actuels. Seule la première ligne est enregistrée pour l’instant.</p></div>
                  <button class="button button-small button-secondary" type="button" data-honey-add>Ajouter un format</button>
                </div>
                <div class="admin-honey-formats" data-honey-formats></div>
              </div>
            @endif
            <div class="button-row admin-card-actions">
              <button class="button" type="submit"><span aria-hidden="true">✓</span> Enregistrer les modifications</button>
            </div>
          </form>
          <div class="admin-product-utility-actions">
            <form method="POST" action="{{ route('produits.visibilite', $produit) }}">
              @csrf
              @method('PUT')
              <button class="button button-secondary" type="submit">{{ $produit->visible ? 'Masquer sur le site' : 'Rendre visible sur le site' }}</button>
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
