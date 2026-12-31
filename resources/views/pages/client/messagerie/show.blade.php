@extends('layouts.app')

@section('title', 'Conversation · Pharmacie du Plateau')
@section('description', 'Consultez les messages échangés avec la Pharmacie du Plateau.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="messagerie-client-conversation">
  <section class="section">
    <div class="container narrow">
      <p><a href="{{ route('messagerie') }}">← Retour à ma messagerie</a></p>
      <h1 class="display-title page-title">Conversation du {{ $conversation->created_at->format('d/m/Y') }}</h1>
      <p><span class="badge">{{ \App\Models\Conversation::STATUTS[$conversation->statut] ?? $conversation->statut }}</span></p>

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

      <div class="messagerie-thread" aria-label="Historique des messages">
        @forelse ($messages as $message)
          <article class="messagerie-message {{ $message->auteur_role === 'client' ? 'messagerie-message--client' : 'messagerie-message--personnel' }}">
            <p class="messagerie-message__meta">
              <strong>{{ $message->auteur_role === 'client' ? 'Vous' : 'Pharmacie du Plateau' }}</strong>
              <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y à H:i') }}</time>
            </p>
            <p class="messagerie-message__body">{{ $message->contenu }}</p>
          </article>
        @empty
          <p class="muted">Aucun message dans cette conversation.</p>
        @endforelse
      </div>
      {{ $messages->links() }}

      @if (! $conversation->estCloturee())
        <form class="form-panel" method="POST" action="{{ route('messagerie.messages.store', $conversation) }}">
          @csrf
          <div class="field">
            <label for="message-reponse">Votre message</label>
            <textarea id="message-reponse" name="contenu" rows="4" maxlength="5000" required>{{ old('contenu') }}</textarea>
          </div>
          <button class="button" type="submit">Envoyer</button>
        </form>
        <form method="POST" action="{{ route('messagerie.close', $conversation) }}" onsubmit="return confirm('Clôturer cette conversation ? Elle ne pourra plus être reprise.');" style="margin-top:14px">
          @csrf
          <button class="button button-small button-secondary" type="submit">Clôturer la conversation</button>
        </form>
      @else
        <div class="notice" role="status">
          <span class="notice-icon" aria-hidden="true">i</span>
          <p>Cette conversation a été clôturée le {{ $conversation->fermee_le?->format('d/m/Y à H:i') }}. Elle ne peut plus recevoir de message ni être rouverte. Pour nous écrire à nouveau, commencez une nouvelle conversation.</p>
        </div>
      @endif
    </div>
  </section>
</main>
@endsection
