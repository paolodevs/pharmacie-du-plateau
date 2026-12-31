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
    <form class="surface-card admin-product-form" method="POST" action="{{ route('produits.store') }}" enctype="multipart/form-data" data-vitrine-catalogue="{{ route('catalogue') }}" data-vitrine-miel="{{ route('miel') }}">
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
        <div class="admin-product-catalogue-fields" data-product-catalogue-fields>
          <div class="form-group">
            <label for="format">Format (facultatif)</label>
            <input id="format" name="format" type="text" maxlength="160" value="{{ old('format') }}">
          </div>
          <div class="form-group">
            <label for="prix_fcfa">Prix indicatif (FCFA, facultatif)</label>
            <input id="prix_fcfa" name="prix_fcfa" type="number" min="0" max="10000000" step="1" value="{{ old('prix_fcfa') }}">
          </div>
        </div>
      </div>
      <input type="hidden" name="position" value="{{ old('position', 0) }}" data-product-position>
      <label class="admin-checkbox">
        <input type="hidden" name="visible" value="0">
        <input type="checkbox" name="visible" value="1" @checked(old('visible', '1') === '1')>
        Visible sur le site
      </label>

      <div class="admin-honey-builder" data-honey-builder>
        <div class="admin-honey-formats-header">
          <div>
            <strong>Formats disponibles du miel</strong>
            <p class="small muted">Chaque format et son prix sont enregistrés séparément. Une image par format est facultative.</p>
          </div>
          <button class="button button-small button-secondary" type="button" data-honey-add>Ajouter un format</button>
        </div>
        <input type="hidden" name="formats_present" value="1">
        <input type="hidden" name="format" value="{{ old('format') }}" data-honey-legacy-format disabled>
        <input type="hidden" name="prix_fcfa" value="{{ old('prix_fcfa') }}" data-honey-legacy-price disabled>
        @php
          $formatsCreation = old('formats', old('categorie') === 'miel' && filled(old('format'))
            ? [['format' => old('format'), 'prix_fcfa' => old('prix_fcfa')]]
            : []);
        @endphp
        <div class="admin-honey-formats" data-honey-formats data-next-index="{{ count($formatsCreation) }}">
          @foreach ($formatsCreation as $index => $formatCreation)
            <div class="admin-honey-format-row" data-honey-format-row>
              <div class="form-group">
                <label for="new-format-{{ $index }}">Format du pot</label>
                <input id="new-format-{{ $index }}" name="formats[{{ $index }}][format]" type="text" maxlength="160" required data-honey-format value="{{ $formatCreation['format'] ?? '' }}">
              </div>
              <div class="form-group">
                <label for="new-price-{{ $index }}">Prix indicatif (FCFA)</label>
                <input id="new-price-{{ $index }}" name="formats[{{ $index }}][prix_fcfa]" type="number" min="0" max="10000000" step="1" data-honey-price value="{{ $formatCreation['prix_fcfa'] ?? '' }}">
              </div>
              <div class="admin-honey-format-image">
                <label class="admin-media-choice" for="new-image-{{ $index }}"><span>Image de ce format (facultative)</span><input id="new-image-{{ $index }}" name="formats[{{ $index }}][image]" type="file" accept="image/jpeg,image/png,image/webp,image/avif" data-honey-image-input></label>
                <div class="admin-media-preview" data-honey-image-preview hidden><div class="admin-media-preview-head"><strong data-honey-image-label>Image sélectionnée</strong><button class="button button-small button-secondary" type="button" data-honey-image-remove>Retirer</button></div><img data-honey-image alt="Aperçu de l’image du format" hidden></div>
                <label class="admin-checkbox admin-honey-remove-image"><input type="checkbox" name="formats[{{ $index }}][remove_image]" value="1"> Supprimer l’image enregistrée</label>
              </div>
              <button class="button button-small button-secondary" type="button" data-honey-remove aria-label="Supprimer ce format" @if ($produit->formats->count() === 1) disabled title="Un miel doit conserver au moins un format." @endif>Supprimer ce format</button>
            </div>
          @endforeach
        </div>
      </div>

      @include('pages.admin.partials.produit-media', ['produit' => null, 'prefixe' => 'new'])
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
          <form method="POST" action="{{ route('produits.update', $produit) }}" enctype="multipart/form-data" data-preview-url="{{ $produit->categorie === 'miel' ? route('miel') : route('catalogue') }}">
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
              @if ($produit->categorie === 'catalogue')
                <div class="admin-product-catalogue-fields" data-product-catalogue-fields>
                  <div class="form-group">
                    <label for="format-{{ $produit->id }}">Format (facultatif)</label>
                    <input id="format-{{ $produit->id }}" name="format" type="text" maxlength="160" value="{{ $produit->format }}">
                  </div>
                  <div class="form-group">
                    <label for="prix-{{ $produit->id }}">Prix indicatif (FCFA, facultatif)</label>
                    <input id="prix-{{ $produit->id }}" name="prix_fcfa" type="number" min="0" max="10000000" step="1" value="{{ $produit->prix_fcfa }}">
                  </div>
                </div>
              @endif
            </div>
            @if ($produit->categorie === 'miel')
              <input type="hidden" name="format" value="{{ $produit->format }}" data-honey-legacy-format disabled>
              <input type="hidden" name="prix_fcfa" value="{{ $produit->prix_fcfa }}" data-honey-legacy-price disabled>
              <div class="admin-honey-builder" data-honey-builder>
                <div class="admin-honey-formats-header">
                <div><strong>Formats disponibles du miel</strong><p class="small muted">Modifiez, ajoutez ou supprimez les formats et leurs prix. Une image est conservée sans nouvel envoi.</p></div>
                  <button class="button button-small button-secondary" type="button" data-honey-add>Ajouter un format</button>
                </div>
              <input type="hidden" name="formats_present" value="1">
              <div class="admin-honey-formats" data-honey-formats data-next-index="{{ $produit->formats->count() }}">
                @foreach ($produit->formats as $index => $format)
                  <div class="admin-honey-format-row" data-honey-format-row>
                    <input type="hidden" name="formats[{{ $index }}][id]" value="{{ $format->id }}">
                    <div class="form-group">
                      <label for="format-{{ $produit->id }}-{{ $format->id }}">Format du pot</label>
                      <input id="format-{{ $produit->id }}-{{ $format->id }}" name="formats[{{ $index }}][format]" type="text" maxlength="160" required data-honey-format value="{{ $format->format }}">
                    </div>
                    <div class="form-group">
                      <label for="prix-{{ $produit->id }}-{{ $format->id }}">Prix indicatif (FCFA)</label>
                      <input id="prix-{{ $produit->id }}-{{ $format->id }}" name="formats[{{ $index }}][prix_fcfa]" type="number" min="0" max="10000000" step="1" data-honey-price value="{{ $format->prix_fcfa }}">
                    </div>
                    <div class="admin-honey-format-image">
                      <label class="admin-media-choice" for="image-{{ $produit->id }}-{{ $format->id }}"><span>Image de ce format (facultative)</span><input id="image-{{ $produit->id }}-{{ $format->id }}" name="formats[{{ $index }}][image]" type="file" accept="image/jpeg,image/png,image/webp,image/avif" data-honey-image-input></label>
                      @if ($format->image_path)
                        <img class="admin-saved-format-image" src="{{ Storage::disk('public')->url($format->image_path) }}" alt="Image enregistrée pour le format {{ $format->format }}" loading="lazy">
                      @endif
                      <div class="admin-media-preview" data-honey-image-preview hidden><div class="admin-media-preview-head"><strong data-honey-image-label>Image sélectionnée</strong><button class="button button-small button-secondary" type="button" data-honey-image-remove>Retirer</button></div><img data-honey-image alt="Aperçu de l’image du format" hidden></div>
                      <label class="admin-checkbox admin-honey-remove-image"><input type="checkbox" name="formats[{{ $index }}][remove_image]" value="1"> Supprimer l’image enregistrée</label>
                    </div>
                    <button class="button button-small button-secondary" type="button" data-honey-remove aria-label="Supprimer ce format">Supprimer ce format</button>
                  </div>
                @endforeach
              </div>
              </div>
            @endif
            @include('pages.admin.partials.produit-media', ['produit' => $produit, 'prefixe' => 'product-'.$produit->id])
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
