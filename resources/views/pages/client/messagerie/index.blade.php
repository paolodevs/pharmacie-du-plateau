@extends('layouts.app')

@section('title', 'Ma messagerie · Pharmacie du Plateau')
@section('description', 'Échangez par message privé avec la Pharmacie du Plateau.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="messagerie-client">
  <section class="section">
    <div class="container narrow">
      <h1 class="display-title page-title">Ma messagerie</h1>

      @if (session('status'))
        <div class="notice" role="status"><span class="notice-icon" aria-hidden="true">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" role="alert"><span class="notice-icon" aria-hidden="true">!</span><p>{{ $errors->first() }}</p></div>
      @endif

      <div class="notice notice-danger" role="note">
        <span class="notice-icon" aria-hidden="true">!</span>
        <p>Cette messagerie ne traite pas les urgences et ne fournit ni diagnostic ni prescription automatisés. En cas d’urgence, contactez les services d’urgence ou rendez-vous dans un centre de santé.</p>
      </div>
      <p class="small muted">Les réponses ne sont pas nécessairement immédiates. Votre message sera traité selon les horaires de la pharmacie : {{ $horaires }}.</p>

      <form class="form-panel" method="POST" action="{{ route('messagerie.store') }}">
        @csrf
        <h2 style="font-size:1.6rem">Commencer une conversation</h2>
        <div class="field">
          <label for="message-initial">Votre message</label>
          <textarea id="message-initial" name="contenu" rows="5" maxlength="5000" required>{{ old('contenu') }}</textarea>
        </div>
        <button class="button" type="submit">Envoyer à la pharmacie</button>
      </form>

      <h2 style="font-size:1.6rem;margin-top:34px">Mes conversations</h2>
      <div class="messagerie-list">
        @forelse ($conversations as $conversation)
          <article class="form-panel messagerie-card">
            <div class="messagerie-card__heading">
              <h3>Conversation du {{ $conversation->created_at->format('d/m/Y à H:i') }}</h3>
              <span class="badge">{{ \App\Models\Conversation::STATUTS[$conversation->statut] ?? $conversation->statut }}</span>
            </div>
            <p class="small muted">
              @if ($conversation->responsable)
                Responsable : {{ $conversation->responsable->name }}
              @else
                En attente de prise en charge par l’équipe
              @endif
              @if ($conversation->messages_non_lus > 0)
                · {{ $conversation->messages_non_lus }} message(s) non lu(s)
              @endif
            </p>
            <a class="button button-small button-secondary" href="{{ route('messagerie.show', $conversation) }}">Ouvrir la conversation</a>
          </article>
        @empty
          <p class="muted">Vous n’avez encore aucune conversation.</p>
        @endforelse
      </div>

      {{ $conversations->links() }}
    </div>
  </section>
</main>
@endsection
