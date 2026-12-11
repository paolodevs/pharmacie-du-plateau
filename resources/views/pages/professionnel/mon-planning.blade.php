@extends('layouts.app')

@section('title', 'Mon planning · Pharmacie du Plateau')
@section('description', 'Mes tâches de la semaine.')
@section('robots', 'noindex, nofollow')

@section('content')
@php
    $precedente = $lundi->copy()->subWeek()->toDateString();
    $suivante = $lundi->copy()->addWeek()->toDateString();
    $cetteSemaine = $lundi->isSameDay(\App\Models\TachePlanning::lundiDe(null));
@endphp
<main id="main-content" data-page="mon-planning">
  <section class="page-hero">
    <div class="container">
      <div class="breadcrumbs">
        <a href="{{ route('home') }}" data-transition>Accueil</a>
        <span aria-hidden="true">/</span>
        <span>Mon planning</span>
      </div>
      <span class="eyebrow reveal">Espace professionnel</span>
      <h1 class="display-title page-title" data-split-title>Mon planning</h1>
      <p class="lead reveal">Notez ce que vous ferez cette semaine, puis cliquez sur « Tâche terminée » quand c’est fait. L’administratrice peut voir et vérifier.</p>
    </div>
  </section>

  <section class="section">
    <div class="container">
      @if (session('status'))
        <div class="notice"><span class="notice-icon" aria-hidden="true">i</span><p>{{ session('status') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="notice notice-danger" role="alert"><span class="notice-icon" aria-hidden="true">!</span><p>{{ $errors->first() }}</p></div>
      @endif

      <div class="table-toolbar">
        <h2 style="font-size:1.6rem">Semaine du {{ $lundi->locale('fr')->isoFormat('D MMMM YYYY') }}</h2>
        <span class="badge">{{ $faites }} / {{ $total }} terminée{{ $faites > 1 ? 's' : '' }}</span>
      </div>
      <p class="small">
        <a href="{{ route('mon-planning', ['semaine' => $precedente]) }}">← Semaine précédente</a> ·
        @unless ($cetteSemaine)<a href="{{ route('mon-planning') }}">Cette semaine</a> · @endunless
        <a href="{{ route('mon-planning', ['semaine' => $suivante]) }}">Semaine suivante →</a>
      </p>

      @for ($i = 0; $i < 7; $i++)
        @php $jour = $lundi->copy()->addDays($i); $liste = $parJour->get($jour->toDateString(), collect()); @endphp
        <div class="form-panel" style="margin-top:14px">
          <h3 style="font-size:1.2rem;text-transform:capitalize">{{ $jour->locale('fr')->isoFormat('dddd D MMMM') }}@if ($jour->isToday()) <span class="badge">Aujourd’hui</span>@endif</h3>
          @forelse ($liste as $t)
            <div style="border-top:1px solid rgba(0,0,0,.1);padding:10px 0">
              <p style="margin:0">
                @if ($t->estTerminee())<span aria-hidden="true">✓</span> <s>{{ $t->titre }}</s>@else{{ $t->titre }}@endif
                @if ($t->estVerifiee())
                  <span class="badge">Vérifiée par {{ $t->verifieePar?->name ?? 'l’administratrice' }}</span>
                @elseif ($t->estTerminee())
                  <span class="badge">Terminée le {{ $t->terminee_le->format('d/m à H:i') }}</span>
                @endif
              </p>
              @unless ($t->estVerifiee())
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">
                  <form method="POST" action="{{ route('planning.terminer', $t) }}">
                    @csrf
                    @method('PUT')
                    <button class="button button-small {{ $t->estTerminee() ? 'button-secondary' : '' }}" type="submit">{{ $t->estTerminee() ? 'Rouvrir' : 'Tâche terminée' }}</button>
                  </form>
                  @unless ($t->estTerminee())
                    <form method="POST" action="{{ route('planning.destroy', $t) }}" onsubmit="return confirm('Supprimer cette tâche ?');">
                      @csrf
                      @method('DELETE')
                      <button class="button button-small button-secondary" type="submit">Supprimer</button>
                    </form>
                  @endunless
                </div>
                @unless ($t->estTerminee())
                  <details style="margin-top:8px">
                    <summary class="small">Modifier</summary>
                    <form method="POST" action="{{ route('planning.update', $t) }}" class="adm-inline" style="margin-top:8px">
                      @csrf
                      @method('PUT')
                      <input class="filter-control" name="titre" value="{{ $t->titre }}" maxlength="160" required aria-label="Description de la tâche">
                      <input class="filter-control" type="date" name="date" value="{{ $t->date->toDateString() }}" required aria-label="Jour">
                      <button class="button button-small button-secondary" type="submit">Enregistrer</button>
                    </form>
                  </details>
                @endunless
              @endunless
            </div>
          @empty
            <p class="small muted" style="margin:6px 0 0">Aucune tâche ce jour-là.</p>
          @endforelse
        </div>
      @endfor

      <form class="form-panel" method="POST" action="{{ route('planning.store') }}" style="margin-top:24px">
        @csrf
        <h3>Ajouter une tâche</h3>
        <div class="field-grid">
          <div class="field"><label for="t-titre">Ce que je ferai</label><input id="t-titre" name="titre" maxlength="160" value="{{ old('titre') }}" required></div>
          <div class="field"><label for="t-date">Jour</label><input id="t-date" type="date" name="date" value="{{ old('date', today()->between($lundi, $lundi->copy()->addDays(6)) ? today()->toDateString() : $lundi->toDateString()) }}" required></div>
        </div>
        <button class="button" type="submit">Ajouter</button>
      </form>
    </div>
  </section>
</main>
@endsection
