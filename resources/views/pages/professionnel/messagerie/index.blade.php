@extends('layouts.app')

@section('title', 'Messagerie · Pharmacie du Plateau')
@section('description', 'Conversations privées des clients avec la pharmacie.')
@section('robots', 'noindex, nofollow')

@section('content')
<main id="main-content" data-page="messagerie-pro">
  <section class="section">
    <div class="container">
      <h1 class="display-title page-title">Messagerie clients</h1>
      <p class="lead">Les employés autorisés peuvent consulter et prendre en charge les conversations. Chaque membre du personnel dispose de son propre suivi des messages lus.</p>

      @if (session('status'))
        <div class="notice" role="status"><span class="notice-icon" aria-hidden="true">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" role="alert"><span class="notice-icon" aria-hidden="true">!</span><p>{{ $errors->first() }}</p></div>
      @endif

      @if ($conversations->isEmpty())
        <p class="muted">Aucune conversation n’a été reçue.</p>
      @else
        <div class="data-table-wrap">
          <table class="data-table">
            <caption class="visually-hidden">Conversations privées des clients</caption>
            <thead>
              <tr><th scope="col">Reçue</th><th scope="col">Client</th><th scope="col">Responsable actuel</th><th scope="col">Statut</th><th scope="col">Messages non lus par vous</th><th scope="col">Action</th></tr>
            </thead>
            <tbody>
              @foreach ($conversations as $conversation)
                <tr>
                  <td>{{ $conversation->created_at->format('d/m/Y H:i') }}</td>
                  <td>{{ $conversation->client?->name ?? 'Compte archivé' }}</td>
                  <td>{{ $conversation->responsable?->name ?? 'Non attribuée' }}</td>
                  <td><span class="badge">{{ \App\Models\Conversation::STATUTS[$conversation->statut] ?? $conversation->statut }}</span></td>
                  <td>{{ $conversation->messages_non_lus }}</td>
                  <td><a href="{{ route('messagerie-pro.show', $conversation) }}">Ouvrir</a></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        {{ $conversations->links() }}
      @endif
    </div>
  </section>
</main>
@endsection
