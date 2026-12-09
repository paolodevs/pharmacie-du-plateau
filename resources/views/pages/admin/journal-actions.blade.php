@extends('layouts.admin')

@section('title', 'Journal des actions importantes · Pharmacie du Plateau')
@section('description', 'Qui a fait quoi, et quand, dans l’espace de gestion.')
@section('page', 'journal-actions')
@section('crumb', 'Journal des actions importantes')
@section('heading', 'Journal des actions importantes')
@section('lead', 'Qui a fait quoi, et quand, dans l’espace de gestion. Aucune donnée de santé ni mot de passe n’y est enregistré.')

@section('reel', '1')

@section('content')
@if ($actions->isEmpty())
  <p class="muted">Aucune action enregistrée pour le moment.</p>
@else
  <div class="data-table-wrap">
    <table class="data-table">
      <caption class="visually-hidden">Actions importantes enregistrées</caption>
      <thead><tr><th>Quand</th><th>Qui</th><th>Action</th><th>Détail</th></tr></thead>
      <tbody>
        @foreach ($actions as $a)
          <tr>
            <td>{{ $a->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ $a->user?->name ?? $a->auteur ?? 'Compte supprimé' }}</td>
            <td><span class="badge">{{ $a->libelle() }}</span></td>
            <td>
              @if ($a->details)
                @foreach ($a->details as $cle => $valeur)
                  {{ str_replace('_', ' ', $cle) }} : {{ is_array($valeur) ? json_encode($valeur) : $valeur }}@if (! $loop->last) · @endif
                @endforeach
              @else
                -
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @if ($actions->hasPages())
    <p class="small" style="margin-top:14px">
      @if ($actions->previousPageUrl()) <a href="{{ $actions->previousPageUrl() }}">← Plus récentes</a> @endif
      Page {{ $actions->currentPage() }} sur {{ $actions->lastPage() }}
      @if ($actions->nextPageUrl()) <a href="{{ $actions->nextPageUrl() }}">Plus anciennes →</a> @endif
    </p>
  @endif
@endif
<p class="small muted" style="margin-top:14px">Seules des informations utiles et non sensibles sont conservées : auteur, date, action et dates concernées.</p>
@endsection
