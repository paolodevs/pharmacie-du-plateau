@extends('layouts.admin')

@section('title', 'Planning de l’équipe · Pharmacie du Plateau')
@section('description', 'Tâches de la semaine du personnel et vérification du travail accompli.')
@section('page', 'planning-equipe')
@section('crumb', 'Planning de l’équipe')
@section('heading', 'Planning de l’équipe')
@section('lead', 'Les tâches que chaque membre du personnel a notées pour la semaine. '.($peutVerifier ? 'Vérifiez celles qui sont réellement accomplies.' : 'Vous voyez les postes qui vous ont été accordés.'))
@section('reel', '1')

@section('content')
@php
    $precedente = $lundi->copy()->subWeek()->toDateString();
    $suivante = $lundi->copy()->addWeek()->toDateString();
@endphp

@if (session('status'))
  <div class="notice"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
@endif
@if ($errors->any())
  <div class="notice notice-danger"><span class="notice-icon">!</span><p>{{ $errors->first() }}</p></div>
@endif

<div class="table-toolbar"><h2 style="font-size:1.6rem">Semaine du {{ $lundi->locale('fr')->isoFormat('D MMMM YYYY') }}</h2></div>
<p class="small">
  <a href="{{ route('planning-equipe', ['semaine' => $precedente]) }}">← Semaine précédente</a> ·
  <a href="{{ route('planning-equipe') }}">Cette semaine</a> ·
  <a href="{{ route('planning-equipe', ['semaine' => $suivante]) }}">Semaine suivante →</a>
</p>

@forelse ($personnes as $p)
  @php $liste = $taches->get($p->id, collect()); @endphp
  <div class="form-panel" style="margin-top:16px">
    <h3 style="font-size:1.2rem">{{ $p->name }} <span class="small muted">· {{ $p->poste?->nom ?? 'Sans poste' }}</span>
      <span class="badge">{{ $liste->filter->estTerminee()->count() }} / {{ $liste->count() }} terminée{{ $liste->filter->estTerminee()->count() > 1 ? 's' : '' }}</span>
    </h3>
    @forelse ($liste as $t)
      <div style="border-top:1px solid rgba(0,0,0,.1);padding:8px 0;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
        <span class="small muted" style="min-width:110px">{{ $t->date->locale('fr')->isoFormat('ddd D MMM') }}</span>
        <span>@if ($t->estTerminee())<s>{{ $t->titre }}</s>@else{{ $t->titre }}@endif</span>
        @if ($t->estVerifiee())
          <span class="badge">Vérifiée par {{ $t->verifieePar?->name ?? '—' }}</span>
        @elseif ($t->estTerminee())
          <span class="badge">Terminée le {{ $t->terminee_le->format('d/m à H:i') }}</span>
        @else
          <span class="badge">À faire</span>
        @endif
        @if ($peutVerifier && $t->estTerminee())
          <form method="POST" action="{{ route('planning.verifier', $t) }}">
            @csrf
            @method('PUT')
            <button class="button button-small {{ $t->estVerifiee() ? 'button-secondary' : '' }}" type="submit">{{ $t->estVerifiee() ? 'Annuler la vérification' : 'Marquer comme vérifiée' }}</button>
          </form>
        @endif
      </div>
    @empty
      <p class="small muted" style="margin:6px 0 0">Aucune tâche notée cette semaine.</p>
    @endforelse
  </div>
@empty
  <p class="muted">Aucun planning à afficher.@unless ($peutVerifier) Demandez à l’administratrice quels postes vous pouvez consulter.@endunless</p>
@endforelse
@endsection
