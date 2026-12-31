@extends('layouts.app')

@section('title', 'Conversation client · Pharmacie du Plateau')
@section('description', 'Consultez une conversation privée avec un client.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="messagerie-pro-conversation">
  <section class="section">
    <div class="container narrow">
      <p><a href="{{ route('messagerie-pro') }}">← Retour aux conversations</a></p>
      <h1 class="display-title page-title">Conversation avec {{ $conversation->client?->name ?? 'un compte archivé' }}</h1>

      @if (session('status'))
        <div class="notice" role="status"><span class="notice-icon" aria-hidden="true">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" role="alert"><span class="notice-icon" aria-hidden="true">!</span><p>{{ $errors->first() }}</p></div>
      @endif

      <div class="form-panel">
        <p><strong>Statut :</strong> {{ \App\Models\Conversation::STATUTS[$conversation->statut] ?? $conversation->statut }}</p>
        <p><strong>Responsable actuel :</strong> {{ $conversation->responsable?->name ?? 'Aucun' }}</p>
        @if (! $conversation->estCloturee())
          <form method="POST" action="{{ route('messagerie-pro.prendre', $conversation) }}">
            @csrf
            <button class="button button-small button-secondary" type="submit">
              {{ $conversation->responsable_id === auth()->id() ? 'Confirmer ma responsabilité' : 'Me désigner comme responsable' }}
            </button>
          </form>
        @endif
        @if ($conversation->statut === 'en_attente' && ($conversation->responsable_id === auth()->id() || auth()->user()->isAdmin()))
          <form method="POST" action="{{ route('messagerie-pro.reprendre', $conversation) }}" style="margin-top:10px">
            @csrf
            <button class="button button-small" type="submit">Reprendre le traitement</button>
          </form>
        @endif
        @if ($conversation->estCloturee())
          <p class="small muted">
            Clôturée le {{ $conversation->fermee_le?->format('d/m/Y à H:i') }}
            par {{ $conversation->fermeePar?->name ?? ($conversation->fermee_par_role ?? 'un compte supprimé') }}.
            Cette conversation est définitive et ne peut pas être rouverte.
          </p>
        @endif
      </div>

      <div class="notice notice-danger" role="note">
        <span class="notice-icon" aria-hidden="true">!</span>
        <p>La messagerie ne fournit aucun diagnostic ni prescription automatisés et ne traite pas les urgences ; orientez les urgences vers les services compétents.</p>
      </div>
      <p class="small muted">Les réponses ne sont pas nécessairement immédiates. Traitement selon les horaires de la pharmacie : {{ $horaires }}.</p>

      <div class="messagerie-thread" aria-label="Historique des messages">
        @forelse ($messages as $message)
          <article class="messagerie-message {{ $message->auteur_role === 'personnel' ? 'messagerie-message--personnel' : 'messagerie-message--client' }}">
            <p class="messagerie-message__meta">
              <strong>{{ $message->auteur_role === 'personnel' ? ($message->auteur?->name ?? 'Personnel') : 'Client' }}</strong>
              <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('d/m/Y à H:i') }}</time>
            </p>
            <p class="messagerie-message__body">{{ $message->contenu }}</p>
          </article>
        @empty
          <p class="muted">Aucun message dans cette conversation.</p>
        @endforelse
      </div>
      {{ $messages->links() }}

      @if (! $conversation->estCloturee() && $peutRepondre)
        <form class="form-panel" method="POST" action="{{ route('messagerie-pro.repondre', $conversation) }}">
          @csrf
          <div class="field">
            <label for="reponse-message">Votre réponse</label>
            <textarea id="reponse-message" name="contenu" rows="5" maxlength="5000" required>{{ old('contenu') }}</textarea>
          </div>
          <label style="display:flex;gap:8px;align-items:flex-start;margin:12px 0">
            <input type="checkbox" name="demande_precision" value="1" @checked(old('demande_precision'))>
            <span>Cette réponse demande une précision au client.</span>
          </label>
          <button class="button" type="submit">Envoyer la réponse</button>
        </form>
      @elseif (! $conversation->estCloturee())
        <div class="notice">
          <span class="notice-icon" aria-hidden="true">i</span>
          <p>Vous pouvez consulter cette conversation. Désignez-vous responsable pour pouvoir répondre.</p>
        </div>
      @endif

      @if (! $conversation->estCloturee())
        <form method="POST" action="{{ route('messagerie-pro.close', $conversation) }}" onsubmit="return confirm('Clôturer définitivement cette conversation ?');" style="margin-top:14px">
          @csrf
          <button class="button button-small button-secondary" type="submit">Clôturer la conversation</button>
        </form>
      @endif
    </div>
  </section>
</main>
@endsection
