@extends('layouts.app')

@section('title', 'Le miel de la pharmacie · Pharmacie du Plateau')
@section('description', 'Miel et cire d’abeille de la Pharmacie du Plateau : formats et prix indicatifs.')

@section('content')
<main id="main-content" data-page="miel">
  <section class="page-hero">
    <div class="container">
      <span class="eyebrow reveal">Produit alimentaire</span>
      <h1 class="display-title page-title" data-split-title>Le miel de la pharmacie</h1>
      <p class="lead reveal">Un produit de saison, à découvrir à la pharmacie.</p>
    </div>
  </section>
  <nav class="breadcrumbs page-hero-breadcrumb" aria-label="Fil d’Ariane"><div class="container"><a href="{{ route('home') }}" data-transition>Accueil</a><span aria-hidden="true">/</span><span>Produit alimentaire</span></div></nav>
  <section class="section">
    <div class="container">
      <div class="content-copy">
        @if ($errors->any())
          <div class="notice notice-danger" role="alert">
            @foreach ($errors->all() as $erreur)
              <p>{{ $erreur }}</p>
            @endforeach
          </div>
        @endif
        <span class="chip">Produit alimentaire · pas un médicament</span>
        @if ($produits->isEmpty())
          <p>Aucun produit n’est actuellement affiché.</p>
        @else
          <div class="card-grid two">
            @foreach ($produits as $produit)
              <article class="surface-card">
                <h2>{{ $produit->nom }}</h2>
                @if ($produit->description)
                  <p>{{ $produit->description }}</p>
                @endif
                @include('pages.vitrine.partials.produit-media', ['produit' => $produit])
                <p><strong>Formats et prix :</strong></p>
                <ul>
                  @forelse ($produit->formats as $format)
                    <li>
                      {{ $format->format ?: $produit->nom }}
                      : {{ $format->prix_fcfa === null ? 'Prix non communiqué' : number_format($format->prix_fcfa, 0, ',', ' ').' FCFA' }}
                      @if ($format->prix_fcfa !== null)
                        <span class="small muted">(prix indicatif, à confirmer en pharmacie)</span>
                      @endif
                      @if ($format->image_path)
                        <img src="{{ Storage::disk('public')->url($format->image_path) }}" alt="Image du format {{ $format->format }} de {{ $produit->nom }}" loading="lazy" style="display:block;max-width:220px;max-height:220px;object-fit:contain;border-radius:12px;margin:10px 0">
                      @endif
                    </li>
                  @empty
                    <li>
                      {{ $produit->format ?: $produit->nom }}
                      : {{ $produit->prix_fcfa === null ? 'Prix non communiqué' : number_format($produit->prix_fcfa, 0, ',', ' ').' FCFA' }}
                      @if ($produit->prix_fcfa !== null)
                        <span class="small muted">(prix indicatif, à confirmer en pharmacie)</span>
                      @endif
                    </li>
                  @endforelse
                </ul>
                @auth
                  @if (auth()->user()->role === 'client')
                    <form class="form-panel" method="POST" action="{{ route('mes-commandes.store') }}" style="margin-top:20px">
                      @csrf
                      <h3>Commander ce miel</h3>
                      <input type="hidden" name="produit_id" value="{{ $produit->id }}">
                      @if ($produit->formats->isNotEmpty())
                        <div class="field">
                          <label for="format-{{ $produit->id }}">Format du pot</label>
                          <select id="format-{{ $produit->id }}" name="produit_format_id" required>
                            <option value="">Choisir un format</option>
                            @foreach ($produit->formats as $format)
                              <option value="{{ $format->id }}" @selected((string) old('produit_format_id') === (string) $format->id)>
                                {{ $format->format ?: $produit->nom }} · {{ $format->prix_fcfa === null ? 'prix non communiqué' : number_format($format->prix_fcfa, 0, ',', ' ').' FCFA' }}
                              </option>
                            @endforeach
                          </select>
                        </div>
                      @endif
                      <div class="field">
                        <label for="quantite-{{ $produit->id }}">Nombre de pots (1 à 99)</label>
                        <input id="quantite-{{ $produit->id }}" name="quantite" type="number" min="1" max="99" step="1" value="{{ old('quantite', 1) }}" required>
                      </div>
                      <button class="button" type="submit">Transmettre ma commande</button>
                      <p class="small muted" style="margin-top:10px">La pharmacie confirmera la disponibilité, le prix communiqué et les modalités de retrait. Aucun médicament ne peut être commandé ici.</p>
                    </form>
                  @endif
                @endauth
                @guest
                  <p><a class="button button-small" href="{{ route('login') }}">Connectez-vous pour commander ce miel</a></p>
                @endguest
              </article>
            @endforeach
          </div>
        @endif
        <p><strong>Disponibilité :</strong> le miel est un produit de saison. Contactez la pharmacie ou passez au comptoir pour vérifier sa disponibilité.</p>
        <p><strong>Retrait :</strong> les modalités de retrait et de règlement sont à confirmer directement auprès de la pharmacie.</p>
        <div class="button-row" style="margin-top:20px">
          <a class="button" href="tel:+2290164050405">Appeler le 01 64 05 04 05</a>
          <a class="button button-secondary" href="tel:+2290195132530">Appeler le 01 95 13 25 30</a>
          <a class="button button-secondary" href="{{ route('contact') }}" data-transition>Nous trouver</a>
        </div>
        <p class="small muted" style="margin-top:12px">La commande en ligne concerne uniquement le miel présenté sur cette page. Le catalogue de médicaments reste informatif et ne permet aucun achat en ligne.</p>
      </div>
    </div>
  </section>
</main>
@endsection