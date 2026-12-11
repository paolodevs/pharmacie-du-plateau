@extends('layouts.app')

@section('title', 'Mes demandes · Pharmacie du Plateau')
@section('description', 'Envoyez une demande d’ordonnance ou de disponibilité d’un produit à la Pharmacie du Plateau.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="mes-demandes">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('espace-client') }}" data-transition>Espace client</a>
        <span aria-hidden="true">/</span>
        <span>Mes demandes</span>
      </div>
      <span class="eyebrow reveal">Espace client</span>
      <h1 class="display-title page-title" data-split-title>Mes demandes</h1>
      <p class="lead reveal">Envoyez une ordonnance ou demandez si un produit est disponible. L’équipe vous répond ici.</p>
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

      <form class="form-panel" method="POST" action="{{ route('mes-demandes.store') }}" enctype="multipart/form-data">
        @csrf
        <h2 style="font-size:1.6rem">Nouvelle demande</h2>

        <div class="field">
          <label for="d-type">Type de demande</label>
          <select id="d-type" name="type" required>
            @foreach (\App\Models\Demande::TYPES as $cle => $libelle)
              <option value="{{ $cle }}" @selected(old('type', 'ordonnance') === $cle)>{{ $libelle }}</option>
            @endforeach
          </select>
        </div>

        <div class="field">
          <label for="d-message">Votre message</label>
          <textarea id="d-message" name="message" rows="4" maxlength="1500" placeholder="Ordonnance : précisions éventuelles. Disponibilité : nom du ou des produits.">{{ old('message') }}</textarea>
        </div>

        <div class="field" id="d-bloc-ordonnance">
          <label for="d-ordonnance">Photo ou PDF de l’ordonnance (facultatif, 5 Mo maximum)</label>
          <input id="d-ordonnance" type="file" name="ordonnance" accept="image/jpeg,image/png,application/pdf">
          <label style="display:flex;gap:8px;align-items:flex-start;margin-top:10px">
            <input type="checkbox" name="consentement" value="1" @checked(old('consentement'))>
            <span class="small">J’ai compris que mon ordonnance est une donnée de santé : seuls les membres de l’équipe habilités qui traitent ma demande peuvent la voir, et elle est <strong>supprimée dès que ma demande est traitée</strong>.</span>
          </label>
        </div>

        <button class="button" type="submit">Envoyer ma demande</button>
        <p class="small muted" style="margin-top:12px">Pour une urgence, appelez la pharmacie. Aucun médicament n’est vendu ou envoyé à distance : l’équipe vous répond, vous venez ensuite à la pharmacie.</p>
      </form>
      <script>
        (function () {
          var type = document.querySelector('#d-type');
          var blocOrdonnance = document.querySelector('#d-bloc-ordonnance');

          if (!type || !blocOrdonnance) {
            return;
          }

          var champsOrdonnance = blocOrdonnance.querySelectorAll('input');
          function actualiserBlocOrdonnance() {
            var masquer = type.value === 'disponibilite';
            blocOrdonnance.hidden = masquer;
            champsOrdonnance.forEach(function (champ) {
              champ.disabled = masquer;
            });
          }

          type.addEventListener('change', actualiserBlocOrdonnance);
          actualiserBlocOrdonnance();
        })();
      </script>

      <div class="notice" style="margin-top:22px">
        <span class="notice-icon" aria-hidden="true">i</span>
        <p><strong>Besoin d’un conseil médical ?</strong> Écrivez-nous sur WhatsApp : <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">ouvrir la conversation</a>. Ne remplace pas une consultation.</p>
      </div>

      <h2>Pour une demande ou une question</h2>
      <p>
        Appelez le 01 64 05 04 05 (numéro principal) ou le 01 95 13 25 30,
        ou passez à la pharmacie, du lundi au samedi de 8 h à 22 h,
        et 24 h sur 24 pendant la semaine de garde.
        Vous pouvez aussi écrire depuis la
        <a href="{{ route('contact') }}" data-transition>page Contact</a>,
        sans donnée de santé.
      </p>

      <h2>Ordonnances</h2>
      <p>
        Présentez votre ordonnance directement au comptoir.
        Le pharmacien vous délivre vos médicaments selon la réglementation
        et vous conseille sur leur bon usage.
      </p>

      <h2 style="font-size:1.6rem;margin-top:34px">Mes demandes envoyées</h2>
      @forelse ($demandes as $d)
        <article class="form-panel" style="margin-top:14px">
          <p>
            <strong>{{ $d->libelleType() }}</strong>
            · {{ $d->created_at->format('d/m/Y H:i') }}
            · <span class="badge">{{ $d->libelleStatut() }}</span>
          </p>

          @if ($d->message)
            <p style="white-space:pre-line">{{ $d->message }}</p>
          @endif

          @if ($d->aUneOrdonnance())
            <p class="small muted">Ordonnance jointe (supprimée dès le traitement).</p>
          @endif

          @if ($d->ordonnance_supprimee_le)
            <p class="small muted">
              Ordonnance supprimée le {{ $d->ordonnance_supprimee_le->format('d/m/Y H:i') }}.
            </p>
          @endif

          @if ($d->reponse)
            <div class="notice">
              <span class="notice-icon" aria-hidden="true">✓</span>
              <p>
                <strong>Réponse de la pharmacie :</strong>
                <br>
                <span style="white-space:pre-line">{{ $d->reponse }}</span>
              </p>
            </div>
          @endif

          @if ($d->statut !== 'en_cours')
            <form method="POST" action="{{ route('mes-demandes.destroy', $d) }}" onsubmit="return confirm('Retirer cette demande ?');">
              @csrf
              @method('DELETE')
              <button class="button button-small button-secondary" type="submit">
                Retirer cette demande
              </button>
            </form>
          @endif
        </article>
      @empty
        <p class="muted">Vous n’avez encore envoyé aucune demande.</p>
      @endforelse
    </div>
  </section>
</main>
@endsection
