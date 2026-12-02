@extends('layouts.admin')

@section('title', 'Gestion des horaires & gardes · Pharmacie du Plateau')
@section('description', 'Écran de préparation du planning hebdomadaire, du calendrier de garde et des fermetures exceptionnelles.')
@section('page', 'admin-planning')
@section('crumb', 'Gestion des horaires & gardes')
@section('heading', 'Gestion des horaires & gardes')
@section('lead', 'Écran de préparation du planning hebdomadaire, du calendrier de garde et des fermetures exceptionnelles.')

@section('content')
@if (session('status'))
  <div class="notice"><span class="notice-icon">i</span><p>{{ session('status') }}</p></div>
@endif
@if ($errors->any())
  <div class="notice notice-danger"><span class="notice-icon">!</span><p>{{ $errors->first() }}</p></div>
@endif
@php
    $jours = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
@endphp

<div class="table-toolbar"><h2 style="font-size:1.8rem">Horaires habituels</h2></div>
<div class="data-table-wrap">
  <table class="data-table">
    <thead><tr><th>Jour</th><th>État</th><th>Ouverture</th><th>Fermeture</th></tr></thead>
    <tbody>
      @foreach ($horaires as $h)
        <tr>
          <th scope="row">{{ $jours[$h->jour] }}</th>
          <td>{{ $h->ouvert ? 'Ouvert' : 'Fermé' }}</td>
          <td>{{ $h->ouvert ? substr($h->ouverture, 0, 5) : '-' }}</td>
          <td>{{ $h->ouvert ? substr($h->fermeture, 0, 5) : '-' }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
<div class="table-toolbar" style="margin-top:28px"><h2 style="font-size:1.8rem">Semaines de garde à venir</h2></div>

@if ($gardes->isEmpty())
  <p class="muted">Aucune garde enregistrée pour le moment.</p>
@else
  <div class="data-table-wrap">
    <table class="data-table">
      <thead><tr><th>Début</th><th>Fin</th><th>Note</th><th>Actions</th></tr></thead>
      <tbody>
        @foreach ($gardes as $g)
          <tr>
            <td>{{ $g->debut->format('d/m/Y') }}</td>
            <td>{{ $g->fin->format('d/m/Y') }}</td>
            <td>{{ $g->note ?? '-' }}</td>
            <td>
              <details>
                <summary>Modifier</summary>
                <form method="POST" action="{{ route('gardes.update', $g) }}" class="field-grid" style="margin-top:10px">
                  @csrf
                  @method('PUT')
                  <div class="field"><label for="debut-{{ $g->id }}">Début</label><input id="debut-{{ $g->id }}" type="date" name="debut" value="{{ $g->debut->format('Y-m-d') }}" required></div>
                  <div class="field"><label for="fin-{{ $g->id }}">Fin</label><input id="fin-{{ $g->id }}" type="date" name="fin" value="{{ $g->fin->format('Y-m-d') }}" required></div>
                  <div class="field"><label for="note-{{ $g->id }}">Note</label><input id="note-{{ $g->id }}" name="note" value="{{ $g->note }}" maxlength="255"></div>
                  <button class="button button-small" type="submit">Enregistrer</button>
                </form>
              </details>
              <form method="POST" action="{{ route('gardes.destroy', $g) }}" style="margin-top:8px" onsubmit="return confirm('Supprimer cette garde ?');">
                @csrf
                @method('DELETE')
                <button class="button button-small" type="submit">Supprimer</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

<form class="form-panel" method="POST" action="{{ route('gardes.store') }}" style="margin-top:24px">
  @csrf
  <h3>Ajouter une semaine de garde</h3>
  <div class="field-grid">
    <div class="field"><label for="garde-debut">Début</label><input id="garde-debut" type="date" name="debut" required></div>
    <div class="field"><label for="garde-fin">Fin</label><input id="garde-fin" type="date" name="fin" required></div>
  </div>
  <div class="field"><label for="garde-note">Note (facultatif)</label><input id="garde-note" name="note" maxlength="255"></div>
  <button class="button" type="submit">Enregistrer la garde</button>
</form>

<form class="form-panel" method="POST" action="{{ route('gardes.generer') }}" style="margin-top:24px">
  @csrf
  <h3>Générer les gardes (une semaine toutes les 3 semaines)</h3>
  <p class="muted">Indiquez le premier jour de la prochaine garde : les suivantes sont calculées de 3 semaines en 3 semaines. Vous pourrez ensuite modifier ou supprimer chaque garde, par exemple pour suivre le calendrier de l’Ordre.</p>
  <div class="field-grid">
    <div class="field"><label for="gen-debut">Premier jour de garde</label><input id="gen-debut" type="date" name="debut" required></div>
    <div class="field"><label for="gen-nombre">Nombre de gardes à créer</label><input id="gen-nombre" type="number" name="nombre" min="1" max="26" value="12" required></div>
  </div>
  <button class="button" type="submit">Générer</button>
</form>
@endsection
